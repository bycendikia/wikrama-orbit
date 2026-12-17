<?php

namespace App\Services;

use App\Models\LiveEvent;
use App\Models\LiveEventBagan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TournamentBracketGenerator
{
    public const FORMATS = [
        'single_elimination',
        'double_elimination',
        'round_robin',
        'group_knockout',
        'swiss',
    ];

    /**
     * Hapus seluruh item bagan pada event secara aman (putus self-FK lebih dulu).
     */
    public function clearBagans(LiveEvent $event): void
    {
        LiveEventBagan::where('live_event_id', $event->id)->update([
            'next_match_id'       => null,
            'loser_next_match_id' => null,
        ]);

        LiveEventBagan::where('live_event_id', $event->id)->delete();
    }

    /**
     * Bangun bagan turnamen otomatis untuk seluruh jenis sistem pertandingan.
     *
     * @param  array<int, string>  $rawTeams
     * @param  array<string, mixed>  $options
     */
    public function generate(LiveEvent $event, string $format, array $rawTeams, array $options = []): Collection
    {
        if (!in_array($format, self::FORMATS, true)) {
            throw new \InvalidArgumentException('Format bagan tidak dikenali.');
        }

        $teams = collect($rawTeams)
            ->map(fn ($t) => trim((string) $t))
            ->filter(fn ($t) => $t !== '')
            ->unique()
            ->values()
            ->all();

        if (count($teams) < 2) {
            throw new \InvalidArgumentException('Minimal dibutuhkan 2 tim/peserta untuk membuat bagan.');
        }

        if ($format === 'double_elimination' && count($teams) < 3) {
            throw new \InvalidArgumentException('Gugur Ganda membutuhkan minimal 3 tim/peserta.');
        }

        if ($format === 'group_knockout' && count($teams) < 4) {
            throw new \InvalidArgumentException('Fase Grup + Gugur membutuhkan minimal 4 tim/peserta.');
        }

        if (!empty($options['shuffle'])) {
            shuffle($teams);
        }

        return DB::transaction(function () use ($event, $format, $teams, $options) {
            $this->clearBagans($event);

            $thirdPlace = (bool) ($options['third_place'] ?? false);
            $created = match ($format) {
                'single_elimination' => $this->buildSingleElimination($event, $teams, $thirdPlace, 'main', 'Final'),
                'double_elimination' => $this->buildDoubleElimination($event, $teams),
                'round_robin'        => $this->buildRoundRobin($event, $teams, 'league', 'Pekan '),
                'group_knockout'     => $this->buildGroupKnockout($event, $teams, $options),
                'swiss'              => $this->buildSwissInitial($event, $teams, $options),
            };

            $config = [
                'total_teams'       => count($teams),
                'teams'             => $teams,
                'third_place'       => $thirdPlace,
                'group_count'       => $options['group_count'] ?? null,
                'advance_per_group' => $options['advance_per_group'] ?? null,
                'swiss_rounds'      => $options['swiss_rounds'] ?? null,
            ];

            $event->update([
                'bagan_format' => $format,
                'bagan_config' => $config,
            ]);

            return $created;
        });
    }

    /**
     * Urutan seeding standar turnamen [0..P-1] sehingga unggulan teratas dan BYE terpisah simetris.
     *
     * @return array<int, int>
     */
    private function seededOrder(int $size): array
    {
        $rounds = (int) log($size, 2);
        $seeds = [0, 1];
        for ($r = 1; $r < $rounds; $r++) {
            $next = [];
            $sum = count($seeds) * 2 - 1;
            foreach ($seeds as $s) {
                $next[] = $s;
                $next[] = $sum - $s;
            }
            $seeds = $next;
        }

        return $seeds;
    }

    private function nextPowerOfTwo(int $n): int
    {
        $p = 2;
        while ($p < $n) {
            $p *= 2;
        }

        return $p;
    }

    private function knockoutRoundName(int $matchesInRound, string $finalLabel = 'Final'): string
    {
        return match ($matchesInRound) {
            1       => $finalLabel,
            2       => 'Semifinal',
            4       => 'Perempat Final',
            8       => '16 Besar',
            16      => '32 Besar',
            32      => '64 Besar',
            default => "Babak {$matchesInRound}",
        };
    }

    /**
     * Sistem Gugur (Single Elimination) lengkap dengan BYE pintar & opsional Juara 3.
     */
    private function buildSingleElimination(
        LiveEvent $event,
        array $teams,
        bool $withThirdPlace = false,
        string $bracketGroup = 'main',
        string $finalLabel = 'Final',
        int $startingMatchNumber = 1,
        int $startingUrutan = 1,
        array $slotMetaByIndex = []
    ): Collection {
        $n = count($teams);
        $p = $this->nextPowerOfTwo($n);
        $totalRounds = (int) log($p, 2);
        $order = $this->seededOrder($p);

        $slots = [];
        foreach ($order as $seedIdx) {
            $slots[] = $teams[$seedIdx] ?? 'BYE';
        }

        $matchNum = $startingMatchNumber;
        $urutan = $startingUrutan;
        $rounds = [];

        // Buat ronde 1 sampai Final (agar id match babak berikutnya tersedia saat linking terbalik atau dua pass)
        for ($r = 1; $r <= $totalRounds; $r++) {
            $countInRound = (int) ($p / (2 ** $r));
            $roundName = $this->knockoutRoundName($countInRound, $finalLabel);
            $rounds[$r] = [];

            for ($i = 0; $i < $countInRound; $i++) {
                $p1 = 'Menunggu Pemenang';
                $p2 = 'Menunggu Pemenang';
                $meta = [];

                if ($r === 1) {
                    $p1 = $slots[$i * 2];
                    $p2 = $slots[$i * 2 + 1];
                    if (isset($slotMetaByIndex[$order[$i * 2]])) {
                        $meta['slot_1'] = $slotMetaByIndex[$order[$i * 2]];
                    }
                    if (isset($slotMetaByIndex[$order[$i * 2 + 1]])) {
                        $meta['slot_2'] = $slotMetaByIndex[$order[$i * 2 + 1]];
                    }
                } else {
                    $p1 = 'Pemenang #' . $rounds[$r - 1][$i * 2]->match_number;
                    $p2 = 'Pemenang #' . $rounds[$r - 1][$i * 2 + 1]->match_number;
                }

                $rounds[$r][$i] = LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => $bracketGroup,
                    'round_number'         => $r,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $i + 1,
                    'babak_atau_kategori'  => $roundName,
                    'urutan'               => $urutan++,
                    'pihak_1'              => $p1,
                    'pihak_2'              => $p2,
                    'match_status'         => 'pending',
                    'pemenang_atau_status' => 'Terjadwal',
                    'meta_json'            => empty($meta) ? null : $meta,
                ]);
            }
        }

        // Hubungkan tiap match ke next_match_id (ronde 1 .. totalRounds-1)
        for ($r = 1; $r < $totalRounds; $r++) {
            foreach ($rounds[$r] as $i => $match) {
                $nextMatch = $rounds[$r + 1][intdiv($i, 2)];
                $nextSlot = ($i % 2) + 1;
                $match->update([
                    'next_match_id' => $nextMatch->id,
                    'next_slot'     => $nextSlot,
                ]);

                if ($r === 1 && $nextMatch->pihak_1 === 'Menunggu Pemenang' && $nextSlot === 1) {
                    // Placeholder informatif
                }
            }
        }

        // Tambahkan perebutan Juara 3 jika ada Semifinal (>= 4 slot)
        $thirdPlaceMatch = null;
        if ($withThirdPlace && $totalRounds >= 2) {
            $sfRound = $rounds[$totalRounds - 1];
            $thirdPlaceMatch = LiveEventBagan::create([
                'live_event_id'        => $event->id,
                'tipe_bagan'           => 'match_bracket',
                'bracket_group'        => 'third_place',
                'round_number'         => $totalRounds,
                'match_number'         => $matchNum++,
                'slot_order'           => 2,
                'babak_atau_kategori'  => 'Perebutan Juara 3',
                'urutan'               => $urutan++,
                'pihak_1'              => 'Kalah Semifinal 1',
                'pihak_2'              => 'Kalah Semifinal 2',
                'match_status'         => 'pending',
                'pemenang_atau_status' => 'Terjadwal',
            ]);

            $sfRound[0]->update([
                'loser_next_match_id' => $thirdPlaceMatch->id,
                'loser_next_slot'     => 1,
            ]);
            $sfRound[1]->update([
                'loser_next_match_id' => $thirdPlaceMatch->id,
                'loser_next_slot'     => 2,
            ]);
        }

        // Terapkan auto-BYE dari Ronde 1 ke ronde selanjutnya
        $this->propagateByes($event);

        return $event->bagans()->orderBy('urutan')->get();
    }

    /**
     * Sistem Gugur Ganda (Upper Bracket + Lower Bracket + Grand Final).
     */
    private function buildDoubleElimination(LiveEvent $event, array $teams): Collection
    {
        $n = count($teams);
        $p = max(4, $this->nextPowerOfTwo($n));
        $k = (int) log($p, 2);
        $order = $this->seededOrder($p);

        $slots = [];
        foreach ($order as $seedIdx) {
            $slots[] = $teams[$seedIdx] ?? 'BYE';
        }

        $matchNum = 1;
        $urutan = 1;

        // 1. Upper Bracket (k rounds)
        $wb = [];
        for ($r = 1; $r <= $k; $r++) {
            $count = (int) ($p / (2 ** $r));
            $wbName = 'WB ' . $this->knockoutRoundName($count, 'Final');
            $wb[$r] = [];
            for ($i = 0; $i < $count; $i++) {
                $wbP1 = $r === 1 ? $slots[$i * 2] : ('Pemenang #' . $wb[$r - 1][$i * 2]->match_number);
                $wbP2 = $r === 1 ? $slots[$i * 2 + 1] : ('Pemenang #' . $wb[$r - 1][$i * 2 + 1]->match_number);
                $wb[$r][$i] = LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => 'upper',
                    'round_number'         => $r,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $i + 1,
                    'babak_atau_kategori'  => $wbName,
                    'urutan'               => $urutan++,
                    'pihak_1'              => $wbP1,
                    'pihak_2'              => $wbP2,
                    'match_status'         => 'pending',
                    'pemenang_atau_status' => 'Terjadwal',
                ]);
            }
        }

        for ($r = 1; $r < $k; $r++) {
            foreach ($wb[$r] as $i => $m) {
                $m->update([
                    'next_match_id' => $wb[$r + 1][intdiv($i, 2)]->id,
                    'next_slot'     => ($i % 2) + 1,
                ]);
            }
        }

        // 2. Lower Bracket (2*(k-1) rounds)
        $lb = [];
        $lbTotalRounds = 2 * ($k - 1);

        // LB Round 1: pasangan dari WB Round 1 kalah
        $lbCount1 = (int) ($p / 4);
        $lb[1] = [];
        for ($i = 0; $i < $lbCount1; $i++) {
            $lb[1][$i] = LiveEventBagan::create([
                'live_event_id'        => $event->id,
                'tipe_bagan'           => 'match_bracket',
                'bracket_group'        => 'lower',
                'round_number'         => 1,
                'match_number'         => $matchNum++,
                'slot_order'           => $i + 1,
                'babak_atau_kategori'  => $lbTotalRounds === 2 ? 'LB Ronde 1' : 'LB Ronde 1',
                'urutan'               => $urutan++,
                'pihak_1'              => 'Kalah WB R1 #' . ($i * 2 + 1),
                'pihak_2'              => 'Kalah WB R1 #' . ($i * 2 + 2),
                'match_status'         => 'pending',
                'pemenang_atau_status' => 'Terjadwal',
            ]);
            $wb[1][$i * 2]->update([
                'loser_next_match_id' => $lb[1][$i]->id,
                'loser_next_slot'     => 1,
            ]);
            $wb[1][$i * 2 + 1]->update([
                'loser_next_match_id' => $lb[1][$i]->id,
                'loser_next_slot'     => 2,
            ]);
        }

        $prevLbMatches = $lb[1];
        for ($wbR = 2; $wbR <= $k; $wbR++) {
            $majorRoundNum = 2 * ($wbR - 1);
            $countMajor = count($prevLbMatches);
            $majorName = $majorRoundNum === $lbTotalRounds
                ? 'LB Final'
                : ($majorRoundNum === $lbTotalRounds - 1 ? 'LB Semifinal' : "LB Ronde {$majorRoundNum}");

            $lb[$majorRoundNum] = [];
            $wbLosers = $wb[$wbR];
            if ($wbR % 2 === 0 && count($wbLosers) > 1) {
                $wbLosers = array_reverse($wbLosers);
            }

            for ($j = 0; $j < $countMajor; $j++) {
                $lb[$majorRoundNum][$j] = LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => 'lower',
                    'round_number'         => $majorRoundNum,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $j + 1,
                    'babak_atau_kategori'  => $majorName,
                    'urutan'               => $urutan++,
                    'pihak_1'              => 'Menunggu LB #' . $prevLbMatches[$j]->match_number,
                    'pihak_2'              => 'Kalah WB #' . $wbLosers[$j]->match_number,
                    'match_status'         => 'pending',
                    'pemenang_atau_status' => 'Terjadwal',
                ]);

                $prevLbMatches[$j]->update([
                    'next_match_id' => $lb[$majorRoundNum][$j]->id,
                    'next_slot'     => 1,
                ]);
                $wbLosers[$j]->update([
                    'loser_next_match_id' => $lb[$majorRoundNum][$j]->id,
                    'loser_next_slot'     => 2,
                ]);
            }

            $prevLbMatches = $lb[$majorRoundNum];

            // Minor round jika masih ada lebih dari 1 match di LB Major
            if ($wbR < $k && $countMajor > 1) {
                $minorRoundNum = $majorRoundNum + 1;
                $countMinor = intdiv($countMajor, 2);
                $minorName = $minorRoundNum === $lbTotalRounds - 1 ? 'LB Semifinal' : "LB Ronde {$minorRoundNum}";

                $lb[$minorRoundNum] = [];
                for ($j = 0; $j < $countMinor; $j++) {
                    $lb[$minorRoundNum][$j] = LiveEventBagan::create([
                        'live_event_id'        => $event->id,
                        'tipe_bagan'           => 'match_bracket',
                        'bracket_group'        => 'lower',
                        'round_number'         => $minorRoundNum,
                        'match_number'         => $matchNum++,
                        'slot_order'           => $j + 1,
                        'babak_atau_kategori'  => $minorName,
                        'urutan'               => $urutan++,
                        'pihak_1'              => 'Menunggu LB #' . $prevLbMatches[$j * 2]->match_number,
                        'pihak_2'              => 'Menunggu LB #' . $prevLbMatches[$j * 2 + 1]->match_number,
                        'match_status'         => 'pending',
                        'pemenang_atau_status' => 'Terjadwal',
                    ]);
                    $prevLbMatches[$j * 2]->update([
                        'next_match_id' => $lb[$minorRoundNum][$j]->id,
                        'next_slot'     => 1,
                    ]);
                    $prevLbMatches[$j * 2 + 1]->update([
                        'next_match_id' => $lb[$minorRoundNum][$j]->id,
                        'next_slot'     => 2,
                    ]);
                }
                $prevLbMatches = $lb[$minorRoundNum];
            }
        }

        // 3. Grand Final
        $grandFinal = LiveEventBagan::create([
            'live_event_id'        => $event->id,
            'tipe_bagan'           => 'match_bracket',
            'bracket_group'        => 'grand_final',
            'round_number'         => $k + 1,
            'match_number'         => $matchNum++,
            'slot_order'           => 1,
            'babak_atau_kategori'  => 'Grand Final',
            'urutan'               => $urutan++,
            'pihak_1'              => 'Juara Upper Bracket',
            'pihak_2'              => 'Juara Lower Bracket',
            'match_status'         => 'pending',
            'pemenang_atau_status' => 'Final Akbar',
        ]);

        $wb[$k][0]->update([
            'next_match_id' => $grandFinal->id,
            'next_slot'     => 1,
        ]);
        $prevLbMatches[0]->update([
            'next_match_id' => $grandFinal->id,
            'next_slot'     => 2,
        ]);

        $this->propagateByes($event);

        return $event->bagans()->orderBy('urutan')->get();
    }

    /**
     * Sistem Liga / Round Robin (Algoritma Circle Berger).
     */
    private function buildRoundRobin(
        LiveEvent $event,
        array $teams,
        string $bracketGroup = 'league',
        string $roundPrefix = 'Pekan ',
        int $startingMatchNumber = 1,
        int $startingUrutan = 1
    ): Collection {
        $list = $teams;
        $hasBye = count($list) % 2 !== 0;
        if ($hasBye) {
            $list[] = 'BYE';
        }

        $total = count($list);
        $roundsCount = $total - 1;
        $half = intdiv($total, 2);

        $matchNum = $startingMatchNumber;
        $urutan = $startingUrutan;
        $created = collect();

        $fixed = $list[0];
        $rotating = array_slice($list, 1);

        for ($r = 1; $r <= $roundsCount; $r++) {
            $current = array_merge([$fixed], $rotating);
            $slotOrder = 1;

            for ($i = 0; $i < $half; $i++) {
                $t1 = $current[$i];
                $t2 = $current[$total - 1 - $i];

                // Selang-seling kandang/tandang tiap pekan agar adil
                if ($r % 2 === 0 && $i === 0) {
                    [$t1, $t2] = [$t2, $t1];
                }

                $isByeMatch = ($t1 === 'BYE' || $t2 === 'BYE');
                if ($isByeMatch) {
                    continue;
                }

                $created->push(LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => $bracketGroup,
                    'round_number'         => $r,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $slotOrder++,
                    'babak_atau_kategori'  => $roundPrefix . $r,
                    'urutan'               => $urutan++,
                    'pihak_1'              => $t1,
                    'pihak_2'              => $t2,
                    'match_status'         => 'pending',
                    'pemenang_atau_status' => 'Terjadwal',
                ]));
            }

            // Putar searah jarum jam
            $last = array_pop($rotating);
            array_unshift($rotating, $last);
        }

        return $created;
    }

    /**
     * Sistem Hybrid: Fase Grup (Round Robin per grup) + Babak Gugur (Knockout).
     */
    private function buildGroupKnockout(LiveEvent $event, array $teams, array $options): Collection
    {
        $n = count($teams);
        $groupOpt = $options['group_count'] ?? 'auto';
        $groupCount = is_numeric($groupOpt) ? (int) $groupOpt : $this->autoGroupCount($n);
        $groupCount = max(2, min($groupCount, intdiv($n, 2), 8));

        $advancePerGroup = (int) ($options['advance_per_group'] ?? 2);
        $advancePerGroup = ($advancePerGroup === 1) ? 1 : 2;
        if ($advancePerGroup === 2 && ($n / $groupCount) < 2.0) {
            $advancePerGroup = 1;
        }

        // Distribusi Snake Draft agar sebaran tim merata di setiap grup
        $groups = array_fill(0, $groupCount, []);
        foreach ($teams as $idx => $team) {
            $cycle = intdiv($idx, $groupCount);
            $pos = $idx % $groupCount;
            $gIndex = ($cycle % 2 === 0) ? $pos : ($groupCount - 1 - $pos);
            $groups[$gIndex][] = $team;
        }

        $matchNum = 1;
        $urutan = 1;
        $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

        foreach ($groups as $gIdx => $groupTeams) {
            $letter = $letters[$gIdx] ?? (string) ($gIdx + 1);
            $groupCode = 'grup_' . $letter;
            $groupMatches = $this->buildRoundRobin(
                $event,
                $groupTeams,
                $groupCode,
                "Grup {$letter} - Pekan ",
                $matchNum,
                $urutan
            );
            $matchNum += $groupMatches->count();
            $urutan += $groupMatches->count();
        }

        // Siapkan slot kualifikasi babak gugur silang (Juara Grup A vs Runner-up Grup B, dst.)
        $qualifiers = [];
        $slotMetaByIndex = [];
        if ($advancePerGroup === 2 && $groupCount % 2 === 0) {
            for ($g = 0; $g < $groupCount; $g += 2) {
                $l1 = $letters[$g];
                $l2 = $letters[$g + 1];
                $idx1 = count($qualifiers);
                $qualifiers[] = "Juara Grup {$l1}";
                $slotMetaByIndex[$idx1] = ['group' => "grup_{$l1}", 'rank' => 1];

                $idx2 = count($qualifiers);
                $qualifiers[] = "Runner-up Grup {$l2}";
                $slotMetaByIndex[$idx2] = ['group' => "grup_{$l2}", 'rank' => 2];

                $idx3 = count($qualifiers);
                $qualifiers[] = "Juara Grup {$l2}";
                $slotMetaByIndex[$idx3] = ['group' => "grup_{$l2}", 'rank' => 1];

                $idx4 = count($qualifiers);
                $qualifiers[] = "Runner-up Grup {$l1}";
                $slotMetaByIndex[$idx4] = ['group' => "grup_{$l1}", 'rank' => 2];
            }
        } else {
            for ($g = 0; $g < $groupCount; $g++) {
                $l = $letters[$g];
                for ($rank = 1; $rank <= $advancePerGroup; $rank++) {
                    $idx = count($qualifiers);
                    $label = $rank === 1 ? "Juara Grup {$l}" : "Runner-up Grup {$l}";
                    $qualifiers[] = $label;
                    $slotMetaByIndex[$idx] = ['group' => "grup_{$l}", 'rank' => $rank];
                }
            }
        }

        // Jika menggunakan slot silang yang sudah dipasangkan berurutan (1v2, 3v4) untuk kelipatan 2 sempurna:
        $thirdPlace = (bool) ($options['third_place'] ?? true);
        if (count($qualifiers) === $this->nextPowerOfTwo(count($qualifiers)) && count($qualifiers) <= 16) {
            $this->buildOrderedKnockoutFromSlots($event, $qualifiers, $slotMetaByIndex, $thirdPlace, $matchNum, $urutan);
        } else {
            $this->buildSingleElimination(
                $event,
                $qualifiers,
                $thirdPlace,
                'knockout',
                'Grand Final',
                $matchNum,
                $urutan,
                $slotMetaByIndex
            );
        }

        return $event->bagans()->orderBy('urutan')->get();
    }

    private function buildOrderedKnockoutFromSlots(
        LiveEvent $event,
        array $qualifiers,
        array $slotMetaByIndex,
        bool $withThirdPlace,
        int $startingMatchNumber,
        int $startingUrutan
    ): void {
        $p = count($qualifiers);
        $totalRounds = (int) log($p, 2);
        $matchNum = $startingMatchNumber;
        $urutan = $startingUrutan;
        $rounds = [];

        for ($r = 1; $r <= $totalRounds; $r++) {
            $count = (int) ($p / (2 ** $r));
            $name = $this->knockoutRoundName($count, 'Grand Final');
            $rounds[$r] = [];

            for ($i = 0; $i < $count; $i++) {
                $p1 = $r === 1 ? $qualifiers[$i * 2] : ('Pemenang #' . $rounds[$r - 1][$i * 2]->match_number);
                $p2 = $r === 1 ? $qualifiers[$i * 2 + 1] : ('Pemenang #' . $rounds[$r - 1][$i * 2 + 1]->match_number);
                $meta = [];
                if ($r === 1) {
                    if (isset($slotMetaByIndex[$i * 2])) {
                        $meta['slot_1'] = $slotMetaByIndex[$i * 2];
                    }
                    if (isset($slotMetaByIndex[$i * 2 + 1])) {
                        $meta['slot_2'] = $slotMetaByIndex[$i * 2 + 1];
                    }
                }

                $rounds[$r][$i] = LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => 'knockout',
                    'round_number'         => $r,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $i + 1,
                    'babak_atau_kategori'  => $name,
                    'urutan'               => $urutan++,
                    'pihak_1'              => $p1,
                    'pihak_2'              => $p2,
                    'match_status'         => 'pending',
                    'pemenang_atau_status' => 'Menunggu Fase Grup',
                    'meta_json'            => empty($meta) ? null : $meta,
                ]);
            }
        }

        for ($r = 1; $r < $totalRounds; $r++) {
            foreach ($rounds[$r] as $i => $m) {
                $m->update([
                    'next_match_id' => $rounds[$r + 1][intdiv($i, 2)]->id,
                    'next_slot'     => ($i % 2) + 1,
                ]);
            }
        }

        if ($withThirdPlace && $totalRounds >= 2) {
            $sf = $rounds[$totalRounds - 1];
            $tp = LiveEventBagan::create([
                'live_event_id'        => $event->id,
                'tipe_bagan'           => 'match_bracket',
                'bracket_group'        => 'third_place',
                'round_number'         => $totalRounds,
                'match_number'         => $matchNum++,
                'slot_order'           => 2,
                'babak_atau_kategori'  => 'Perebutan Juara 3',
                'urutan'               => $urutan++,
                'pihak_1'              => 'Kalah Semifinal 1',
                'pihak_2'              => 'Kalah Semifinal 2',
                'match_status'         => 'pending',
                'pemenang_atau_status' => 'Menunggu Semifinal',
            ]);
            $sf[0]->update(['loser_next_match_id' => $tp->id, 'loser_next_slot' => 1]);
            $sf[1]->update(['loser_next_match_id' => $tp->id, 'loser_next_slot' => 2]);
        }
    }

    private function autoGroupCount(int $n): int
    {
        if ($n >= 20) {
            return 8;
        }
        if ($n >= 10) {
            return 4;
        }

        return 2;
    }

    /**
     * Sistem Swiss: generate Ronde 1 (top half vs bottom half) dan siapkan konfigurasi ronde.
     */
    private function buildSwissInitial(LiveEvent $event, array $teams, array $options): Collection
    {
        $n = count($teams);
        $suggestedRounds = max(2, min((int) ceil(log($n, 2)), $n - 1));
        $options['swiss_rounds'] = max(2, min((int) ($options['swiss_rounds'] ?? $suggestedRounds), max(2, $n - 1)));

        $half = intdiv($n, 2);
        $urutan = 1;
        $matchNum = 1;
        $created = collect();

        for ($i = 0; $i < $half; $i++) {
            $t1 = $teams[$i];
            $t2 = $teams[$i + $half];
            $created->push(LiveEventBagan::create([
                'live_event_id'        => $event->id,
                'tipe_bagan'           => 'match_bracket',
                'bracket_group'        => 'swiss',
                'round_number'         => 1,
                'match_number'         => $matchNum++,
                'slot_order'           => $i + 1,
                'babak_atau_kategori'  => 'Ronde Swiss 1',
                'urutan'               => $urutan++,
                'pihak_1'              => $t1,
                'pihak_2'              => $t2,
                'match_status'         => 'pending',
                'pemenang_atau_status' => 'Terjadwal',
            ]));
        }

        // Jika ganjil, tim terbawah mendapat BYE di Ronde 1 (otomatis dihitung menang 1-0)
        if ($n % 2 !== 0) {
            $byeTeam = $teams[$n - 1];
            $created->push(LiveEventBagan::create([
                'live_event_id'        => $event->id,
                'tipe_bagan'           => 'match_bracket',
                'bracket_group'        => 'swiss',
                'round_number'         => 1,
                'match_number'         => $matchNum++,
                'slot_order'           => $half + 1,
                'babak_atau_kategori'  => 'Ronde Swiss 1',
                'urutan'               => $urutan++,
                'pihak_1'              => $byeTeam,
                'pihak_2'              => 'BYE',
                'skor_1'               => '1',
                'skor_2'               => '0',
                'winner_side'          => 1,
                'is_bye'               => true,
                'match_status'         => 'bye',
                'pemenang_atau_status' => $byeTeam . ' (BYE)',
            ]));
        }

        return $created;
    }

    /**
     * Tambah ronde berikutnya pada turnamen Sistem Swiss tanpa rematch.
     */
    public function generateNextSwissRound(LiveEvent $event): int
    {
        if ($event->bagan_format !== 'swiss') {
            throw new \RuntimeException('Ronde Swiss lanjutan hanya berlaku untuk event berformat Sistem Swiss.');
        }

        $existingMatches = $event->bagans()->orderBy('round_number')->orderBy('slot_order')->get();
        if ($existingMatches->isEmpty()) {
            throw new \RuntimeException('Belum ada Ronde 1. Buat bagan Swiss terlebih dahulu.');
        }

        $currentRound = (int) $existingMatches->max('round_number');
        $pendingInCurrent = $existingMatches
            ->where('round_number', $currentRound)
            ->whereNotIn('match_status', ['selesai', 'bye'])
            ->count();

        if ($pendingInCurrent > 0) {
            throw new \RuntimeException("Selesaikan dahulu semua pertandingan pada Ronde Swiss {$currentRound} sebelum mempairing ronde berikutnya.");
        }

        $allTeams = $event->bagan_config['teams'] ?? [];
        if (count($allTeams) < 2) {
            $allTeams = $existingMatches->flatMap(fn ($m) => [$m->pihak_1, $m->pihak_2])
                ->filter(fn ($t) => $t && $t !== 'BYE')
                ->unique()
                ->values()
                ->all();
        }

        $standings = $this->computeStandings($existingMatches, $allTeams);
        $orderedTeams = $standings->pluck('team')->values()->all();

        // Kumpulkan riwayat pairing & BYE
        $playedPairs = [];
        $hadBye = [];
        foreach ($existingMatches as $m) {
            if ($m->is_bye || $m->pihak_2 === 'BYE') {
                $hadBye[$m->pihak_1] = true;
                continue;
            }
            if ($m->pihak_1 && $m->pihak_2) {
                $key = $this->pairKey($m->pihak_1, $m->pihak_2);
                $playedPairs[$key] = true;
            }
        }

        $byeTeam = null;
        $pool = $orderedTeams;
        if (count($pool) % 2 !== 0) {
            for ($i = count($pool) - 1; $i >= 0; $i--) {
                if (empty($hadBye[$pool[$i]])) {
                    $byeTeam = $pool[$i];
                    array_splice($pool, $i, 1);
                    break;
                }
            }
            if ($byeTeam === null) {
                $byeTeam = array_pop($pool);
            }
        }

        $pairs = $this->backtrackSwissPairs($pool, $playedPairs)
            ?? $this->fallbackSequentialPairs($pool);

        $nextRound = $currentRound + 1;
        $matchNum = ((int) $existingMatches->max('match_number')) + 1;
        $urutan = ((int) $existingMatches->max('urutan')) + 1;
        $slotOrder = 1;

        DB::transaction(function () use ($event, $pairs, $byeTeam, $nextRound, &$matchNum, &$urutan, &$slotOrder) {
            foreach ($pairs as [$t1, $t2]) {
                LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => 'swiss',
                    'round_number'         => $nextRound,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $slotOrder++,
                    'babak_atau_kategori'  => "Ronde Swiss {$nextRound}",
                    'urutan'               => $urutan++,
                    'pihak_1'              => $t1,
                    'pihak_2'              => $t2,
                    'match_status'         => 'pending',
                    'pemenang_atau_status' => 'Terjadwal',
                ]);
            }

            if ($byeTeam !== null) {
                LiveEventBagan::create([
                    'live_event_id'        => $event->id,
                    'tipe_bagan'           => 'match_bracket',
                    'bracket_group'        => 'swiss',
                    'round_number'         => $nextRound,
                    'match_number'         => $matchNum++,
                    'slot_order'           => $slotOrder++,
                    'babak_atau_kategori'  => "Ronde Swiss {$nextRound}",
                    'urutan'               => $urutan++,
                    'pihak_1'              => $byeTeam,
                    'pihak_2'              => 'BYE',
                    'skor_1'               => '1',
                    'skor_2'               => '0',
                    'winner_side'          => 1,
                    'is_bye'               => true,
                    'match_status'         => 'bye',
                    'pemenang_atau_status' => $byeTeam . ' (BYE)',
                ]);
            }
        });

        return $nextRound;
    }

    private function pairKey(string $a, string $b): string
    {
        return $a < $b ? "{$a}|||{$b}" : "{$b}|||{$a}";
    }

    /**
     * @param  array<int, string>  $pool
     * @param  array<string, bool>  $playedPairs
     * @return array<int, array{0: string, 1: string}>|null
     */
    private function backtrackSwissPairs(array $pool, array $playedPairs): ?array
    {
        if (empty($pool)) {
            return [];
        }

        $first = array_shift($pool);
        foreach ($pool as $idx => $opponent) {
            if (!empty($playedPairs[$this->pairKey($first, $opponent)])) {
                continue;
            }
            $rest = $pool;
            array_splice($rest, $idx, 1);
            $sub = $this->backtrackSwissPairs($rest, $playedPairs);
            if ($sub !== null) {
                return array_merge([[$first, $opponent]], $sub);
            }
        }

        return null;
    }

    private function fallbackSequentialPairs(array $pool): array
    {
        $pairs = [];
        for ($i = 0; $i + 1 < count($pool); $i += 2) {
            $pairs[] = [$pool[$i], $pool[$i + 1]];
        }

        return $pairs;
    }

    /**
     * Sinkronisasi klasemen Fase Grup -> slot Babak Gugur (Group + Knockout).
     */
    public function syncGroupsToKnockout(LiveEvent $event): int
    {
        if ($event->bagan_format !== 'group_knockout') {
            throw new \RuntimeException('Sinkronisasi grup hanya berlaku untuk format Fase Grup + Gugur.');
        }

        $all = $event->bagans()->get();
        $groupMatches = $all->filter(fn ($m) => str_starts_with((string) $m->bracket_group, 'grup_'))
            ->groupBy('bracket_group');

        $standingsByGroup = [];
        foreach ($groupMatches as $groupKey => $matches) {
            $standingsByGroup[$groupKey] = $this->computeStandings($matches);
        }

        $updatedCount = 0;
        $knockoutMatches = $all->whereIn('bracket_group', ['knockout', 'main'])
            ->where('round_number', 1);

        DB::transaction(function () use ($knockoutMatches, $standingsByGroup, &$updatedCount) {
            foreach ($knockoutMatches as $match) {
                $meta = $match->meta_json ?? [];
                $updates = [];

                if (!empty($meta['slot_1']['group']) && !empty($meta['slot_1']['rank'])) {
                    $gk = $meta['slot_1']['group'];
                    $rk = (int) $meta['slot_1']['rank'] - 1;
                    $teamRow = $standingsByGroup[$gk][$rk] ?? null;
                    if ($teamRow && !empty($teamRow['team'])) {
                        $updates['pihak_1'] = $teamRow['team'];
                    }
                }

                if (!empty($meta['slot_2']['group']) && !empty($meta['slot_2']['rank'])) {
                    $gk = $meta['slot_2']['group'];
                    $rk = (int) $meta['slot_2']['rank'] - 1;
                    $teamRow = $standingsByGroup[$gk][$rk] ?? null;
                    if ($teamRow && !empty($teamRow['team'])) {
                        $updates['pihak_2'] = $teamRow['team'];
                    }
                }

                if (!empty($updates)) {
                    $match->update($updates);
                    $updatedCount++;
                }
            }
        });

        return $updatedCount;
    }

    private function isPlaceholderTeam(?string $name): bool
    {
        if ($name === null || trim($name) === '') {
            return true;
        }

        return str_starts_with($name, 'Menunggu ')
            || str_starts_with($name, 'Pemenang #')
            || str_starts_with($name, 'Kalah ')
            || str_starts_with($name, 'Juara ')
            || str_starts_with($name, 'Runner-up ');
    }

    /**
     * Propagasi otomatis slot BYE di awal turnamen Gugur / Gugur Ganda.
     */
    public function propagateByes(LiveEvent $event): void
    {
        // Loop pass beberapa kali hingga tidak ada lagi match BYE yang baru diproses (Upper -> Lower)
        for ($pass = 0; $pass < 6; $pass++) {
            $changed = false;
            $matches = $event->bagans()->orderBy('round_number')->orderBy('slot_order')->get()->keyBy('id');

            foreach ($matches as $m) {
                $isP1Bye = ($m->pihak_1 === 'BYE');
                $isP2Bye = ($m->pihak_2 === 'BYE');

                if (!$isP1Bye && !$isP2Bye) {
                    continue;
                }

                if ($m->match_status === 'bye') {
                    continue;
                }

                // Tunggu jika lawan di sisi satunya masih berupa placeholder babak sebelumnya
                if ($isP1Bye && !$isP2Bye && $this->isPlaceholderTeam($m->pihak_2)) {
                    continue;
                }
                if ($isP2Bye && !$isP1Bye && $this->isPlaceholderTeam($m->pihak_1)) {
                    continue;
                }

                $winnerSide = null;
                $winnerName = 'BYE';
                if ($isP1Bye && !$isP2Bye) {
                    $winnerSide = 2;
                    $winnerName = $m->pihak_2;
                } elseif (!$isP1Bye && $isP2Bye) {
                    $winnerSide = 1;
                    $winnerName = $m->pihak_1;
                }

                $m->update([
                    'is_bye'               => true,
                    'match_status'         => 'bye',
                    'winner_side'          => $winnerSide,
                    'pemenang_atau_status' => $winnerName === 'BYE' ? 'BYE' : $winnerName . ' (BYE)',
                ]);

                if ($m->next_match_id && isset($matches[$m->next_match_id])) {
                    $targetField = ((int) $m->next_slot === 2) ? 'pihak_2' : 'pihak_1';
                    $matches[$m->next_match_id]->update([$targetField => $winnerName]);
                }

                if ($m->loser_next_match_id && isset($matches[$m->loser_next_match_id])) {
                    $loserField = ((int) $m->loser_next_slot === 2) ? 'pihak_2' : 'pihak_1';
                    $matches[$m->loser_next_match_id]->update([$loserField => 'BYE']);
                }

                $changed = true;
            }

            if (!$changed) {
                break;
            }
        }
    }

    /**
     * Simpan skor/hasil pertandingan & dorong pemenang (dan yang kalah untuk Double Elim / Juara 3) ke babak berikutnya.
     */
    public function recordMatchResult(
        LiveEventBagan $bagan,
        ?string $skor1,
        ?string $skor2,
        ?int $manualWinnerSide = null,
        string $matchStatus = 'selesai',
        ?string $jadwalBagan = null,
        ?string $customStatus = null
    ): void {
        DB::transaction(function () use ($bagan, $skor1, $skor2, $manualWinnerSide, $matchStatus, $jadwalBagan, $customStatus) {
            $s1 = $skor1 !== null && trim($skor1) !== '' ? trim($skor1) : null;
            $s2 = $skor2 !== null && trim($skor2) !== '' ? trim($skor2) : null;

            $winnerSide = $manualWinnerSide;
            if ($winnerSide === null && $s1 !== null && $s2 !== null && is_numeric($s1) && is_numeric($s2)) {
                $n1 = (float) $s1;
                $n2 = (float) $s2;
                if ($n1 > $n2) {
                    $winnerSide = 1;
                } elseif ($n2 > $n1) {
                    $winnerSide = 2;
                } else {
                    $winnerSide = 0; // Seri (untuk Liga/Grup/Swiss)
                }
            }

            // Untuk sistem gugur murni jika seri di waktu normal tanpa pilih manual, jaga status tetap berlangsung kecuali diputuskan pemenang
            $isKnockoutMatch = $bagan->next_match_id !== null
                || in_array($bagan->bracket_group, ['main', 'upper', 'lower', 'grand_final', 'third_place', 'knockout'], true);

            $winnerName = null;
            $loserName = null;
            if ($winnerSide === 1) {
                $winnerName = $bagan->pihak_1;
                $loserName = $bagan->pihak_2;
            } elseif ($winnerSide === 2) {
                $winnerName = $bagan->pihak_2;
                $loserName = $bagan->pihak_1;
            }

            $statusLabel = $customStatus !== null && trim($customStatus) !== '' ? trim($customStatus) : null;
            if ($statusLabel === null) {
                if ($matchStatus === 'berlangsung') {
                    $statusLabel = 'Sedang Berlangsung';
                } elseif ($matchStatus === 'pending') {
                    $statusLabel = 'Terjadwal';
                } elseif ($winnerSide === 1) {
                    $statusLabel = $isKnockoutMatch ? ($bagan->pihak_1 . ' Lolos') : ('Menang ' . $bagan->pihak_1);
                } elseif ($winnerSide === 2) {
                    $statusLabel = $isKnockoutMatch ? ($bagan->pihak_2 . ' Lolos') : ('Menang ' . $bagan->pihak_2);
                } elseif ($winnerSide === 0) {
                    $statusLabel = 'Imbang / Seri';
                } else {
                    $statusLabel = 'Selesai';
                }
            }

            $updatePayload = [
                'skor_1'               => $s1,
                'skor_2'               => $s2,
                'winner_side'          => $winnerSide,
                'match_status'         => $matchStatus,
                'pemenang_atau_status' => $statusLabel,
            ];
            if ($jadwalBagan !== null) {
                $updatePayload['jadwal_bagan'] = trim($jadwalBagan) !== '' ? trim($jadwalBagan) : null;
            }

            $bagan->update($updatePayload);

            // Majukan pemenang jika ada babak berikutnya dan laga selesai/berpemenang
            if ($matchStatus === 'selesai' && $winnerName !== null) {
                if ($bagan->next_match_id) {
                    $next = LiveEventBagan::find($bagan->next_match_id);
                    if ($next) {
                        $slotCol = ((int) $bagan->next_slot === 2) ? 'pihak_2' : 'pihak_1';
                        $next->update([$slotCol => $winnerName]);
                    }
                }
                if ($bagan->loser_next_match_id && $loserName !== null) {
                    $loserNext = LiveEventBagan::find($bagan->loser_next_match_id);
                    if ($loserNext) {
                        $loserSlotCol = ((int) $bagan->loser_next_slot === 2) ? 'pihak_2' : 'pihak_1';
                        $loserNext->update([$loserSlotCol => $loserName]);
                    }
                }

                // Cek bila di next_match/loser_next lawan sebelahnya ternyata BYE -> auto advance
                if ($bagan->next_match_id || $bagan->loser_next_match_id) {
                    $this->propagateByes($bagan->event);
                }
            }
        });
    }

    /**
     * Hitung tabel klasemen (Liga / Fase Grup / Swiss) langsung dari pertandingan.
     *
     * @param  array<int, string>|null  $explicitTeams
     */
    public function computeStandings(Collection $matches, ?array $explicitTeams = null): Collection
    {
        $table = [];

        $initTeam = function (string $name) use (&$table) {
            if ($name === '' || $name === 'BYE') {
                return;
            }
            if (!isset($table[$name])) {
                $table[$name] = [
                    'team'     => $name,
                    'played'   => 0,
                    'won'      => 0,
                    'drawn'    => 0,
                    'lost'     => 0,
                    'gf'       => 0,
                    'ga'       => 0,
                    'gd'       => 0,
                    'points'   => 0,
                    'buchholz' => 0,
                    'opponents'=> [],
                ];
            }
        };

        if ($explicitTeams) {
            foreach ($explicitTeams as $t) {
                $initTeam($t);
            }
        }

        foreach ($matches as $m) {
            $initTeam((string) $m->pihak_1);
            if ($m->pihak_2) {
                $initTeam((string) $m->pihak_2);
            }

            if (!in_array($m->match_status, ['selesai', 'bye'], true)) {
                continue;
            }

            $t1 = (string) $m->pihak_1;
            $t2 = (string) ($m->pihak_2 ?? '');

            if ($m->is_bye || $t2 === 'BYE' || $t2 === '') {
                if (isset($table[$t1])) {
                    $table[$t1]['played']++;
                    $table[$t1]['won']++;
                    $table[$t1]['points'] += 3;
                }
                continue;
            }

            if (!isset($table[$t1], $table[$t2])) {
                continue;
            }

            $hasNumeric = ($m->skor_1 !== null && $m->skor_2 !== null && is_numeric($m->skor_1) && is_numeric($m->skor_2));
            $s1 = $hasNumeric ? (int) $m->skor_1 : null;
            $s2 = $hasNumeric ? (int) $m->skor_2 : null;

            $winner = $m->winner_side;
            if ($winner === null && $s1 !== null && $s2 !== null) {
                $winner = $s1 > $s2 ? 1 : ($s2 > $s1 ? 2 : 0);
            }

            $table[$t1]['played']++;
            $table[$t2]['played']++;
            $table[$t1]['opponents'][] = $t2;
            $table[$t2]['opponents'][] = $t1;

            if ($s1 !== null && $s2 !== null) {
                $table[$t1]['gf'] += $s1;
                $table[$t1]['ga'] += $s2;
                $table[$t2]['gf'] += $s2;
                $table[$t2]['ga'] += $s1;
            }

            if ((int) $winner === 1) {
                $table[$t1]['won']++;
                $table[$t1]['points'] += 3;
                $table[$t2]['lost']++;
            } elseif ((int) $winner === 2) {
                $table[$t2]['won']++;
                $table[$t2]['points'] += 3;
                $table[$t1]['lost']++;
            } elseif ($winner !== null && (int) $winner === 0) {
                $table[$t1]['drawn']++;
                $table[$t2]['drawn']++;
                $table[$t1]['points'] += 1;
                $table[$t2]['points'] += 1;
            }
        }

        foreach ($table as $name => &$row) {
            $row['gd'] = $row['gf'] - $row['ga'];
            $buchholz = 0;
            foreach ($row['opponents'] as $opp) {
                $buchholz += $table[$opp]['points'] ?? 0;
            }
            $row['buchholz'] = $buchholz;
            unset($row['opponents']);
        }
        unset($row);

        return collect($table)
            ->sort(function ($a, $b) {
                return [$b['points'], $b['gd'], $b['gf'], $b['buchholz'], $a['team']]
                    <=> [$a['points'], $a['gd'], $a['gf'], $a['buchholz'], $b['team']];
            })
            ->values();
    }
}
