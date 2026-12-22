<?php

namespace Xolli\ModBisect\Support;

/**
 * Finds the smallest set of mods that still causes the problem.
 *
 * It is a delta debugging search: split the suspects in two, keep the half that still fails, and
 * when neither half fails alone (two mods that only break together), search each half with the
 * other one turned on. One faulty mod takes about log2(n) tests, a pair a few more.
 *
 * The search keeps no state of its own. It is replayed from the start on every call with the
 * results known so far, and stops at the first test it has no result for: that is the next test
 * to run. A run can then be paused, resumed or answered by hand at any time.
 */
class Bisector
{
    /** @var array<string, bool> */
    private array $results;

    private int $candidates = 0;

    /**
     * @param  list<string>  $suspects  mods that may be turned off, in a fixed order
     * @param  list<string>  $pinned  mods that always stay on
     * @param  array<string, list<string>>  $requires  mod => mods it cannot load without
     * @param  array<string, bool>  $results  test key => true when the problem showed up
     */
    public function __construct(
        private array $suspects,
        private array $pinned,
        private array $requires,
        array $results,
    ) {
        $this->results = $results;
    }

    /**
     * @return array{type: 'test', enabled: list<string>, key: string, candidates: int}
     *       | array{type: 'done', culprits: list<string>}
     *       | array{type: 'not_reproduced'}
     *       | array{type: 'not_mods'}
     */
    public function next(): array
    {
        try {
            $this->candidates = count($this->suspects);

            if (!$this->fails($this->suspects)) {
                return ['type' => 'not_reproduced'];
            }

            if ($this->suspects === [] || $this->fails([])) {
                return ['type' => 'not_mods'];
            }

            $culprits = $this->find($this->suspects, []);

            return ['type' => 'done', 'culprits' => $this->ordered($culprits)];
        } catch (NeedsTest $test) {
            return ['type' => 'test', 'enabled' => $test->enabled, 'key' => $test->key, 'candidates' => $test->candidates];
        }
    }

    /**
     * Every mod that is on when the given suspects are on: the pinned ones, and everything they need.
     *
     * @param  list<string>  $suspects
     * @return list<string>
     */
    public function enabledFor(array $suspects): array
    {
        $on = [];
        $queue = array_merge($this->pinned, $suspects);

        while ($queue !== []) {
            $mod = array_shift($queue);

            if (isset($on[$mod])) {
                continue;
            }

            $on[$mod] = true;

            foreach ($this->requires[$mod] ?? [] as $needed) {
                if (!isset($on[$needed])) {
                    $queue[] = $needed;
                }
            }
        }

        return $this->ordered(array_keys($on));
    }

    /**
     * @param  list<string>  $enabled
     */
    public static function key(array $enabled): string
    {
        sort($enabled, SORT_STRING);

        return sha1(implode("\n", $enabled));
    }

    /**
     * Smallest number of tests still needed for one faulty mod among the remaining suspects.
     */
    public static function estimateRemaining(int $candidates): int
    {
        // A half that works means testing the other half too: about 1.5 tests per halving on average.
        return $candidates <= 1 ? 0 : (int) ceil(1.5 * log($candidates, 2));
    }

    /**
     * @param  list<string>  $suspects
     */
    private function fails(array $suspects): bool
    {
        $enabled = $this->enabledFor($suspects);
        $key = self::key($enabled);

        if (!array_key_exists($key, $this->results)) {
            throw new NeedsTest($enabled, $key, $this->candidates);
        }

        return $this->results[$key];
    }

    /**
     * Mods of $candidates that make the problem show up, given that $background is on too. Called
     * only when $background ∪ $candidates fails and $background alone does not.
     *
     * @param  list<string>  $candidates
     * @param  list<string>  $background
     * @return list<string>
     */
    private function find(array $candidates, array $background): array
    {
        $this->candidates = count($candidates);

        if (count($candidates) <= 1) {
            return $candidates;
        }

        $half = intdiv(count($candidates), 2);
        $first = array_slice($candidates, 0, $half);
        $second = array_slice($candidates, $half);

        if ($this->fails(array_merge($background, $first))) {
            return $this->find($first, $background);
        }

        if ($this->fails(array_merge($background, $second))) {
            return $this->find($second, $background);
        }

        // Neither half fails alone: something in each half is needed.
        return array_merge(
            $this->find($first, array_merge($background, $second)),
            $this->find($second, array_merge($background, $first)),
        );
    }

    /**
     * @param  list<string>  $mods
     * @return list<string>
     */
    private function ordered(array $mods): array
    {
        $order = array_flip(array_merge($this->suspects, $this->pinned));

        $mods = array_values(array_unique($mods));
        usort($mods, fn (string $a, string $b) => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX) ?: strcmp($a, $b));

        return $mods;
    }
}
