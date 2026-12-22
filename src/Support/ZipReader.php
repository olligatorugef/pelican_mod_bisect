<?php

namespace Xolli\ModBisect\Support;

/**
 * Reads a few small entries of a zip (a .jar) held in memory, without writing it to disk.
 */
class ZipReader
{
    /** @var array<string, array{method: int, compressed: int, size: int, offset: int}> */
    private array $entries = [];

    public function __construct(private string $data)
    {
        $this->readDirectory();
    }

    public function has(string $name): bool
    {
        return isset($this->entries[$name]);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    /**
     * Content of an entry, or null when it is missing, too big or in a format we can't read.
     */
    public function get(string $name, int $maxSize = 1048576): ?string
    {
        $entry = $this->entries[$name] ?? null;

        if ($entry === null || $entry['size'] > $maxSize) {
            return null;
        }

        $header = substr($this->data, $entry['offset'], 30);

        if (strlen($header) < 30 || substr($header, 0, 4) !== "PK\x03\x04") {
            return null;
        }

        $local = unpack('vnameLength/vextraLength', substr($header, 26, 4));
        $start = $entry['offset'] + 30 + $local['nameLength'] + $local['extraLength'];
        $raw = substr($this->data, $start, $entry['compressed']);

        return match ($entry['method']) {
            0 => $raw,
            8 => ($inflated = @gzinflate($raw, $maxSize + 1)) === false ? null : $inflated,
            default => null,
        };
    }

    private function readDirectory(): void
    {
        // The end of central directory record sits in the last 64 KiB (its comment is at most 65535 bytes).
        $tail = substr($this->data, -65557);
        $position = strrpos($tail, "PK\x05\x06");

        if ($position === false || strlen($tail) - $position < 22) {
            return;
        }

        $end = unpack('vdisk/vdiskStart/vdiskEntries/ventries/Vsize/Voffset', substr($tail, $position + 4, 16));
        $offset = $end['offset'];

        for ($i = 0; $i < $end['entries']; $i++) {
            $record = substr($this->data, $offset, 46);

            if (strlen($record) < 46 || substr($record, 0, 4) !== "PK\x01\x02") {
                return;
            }

            $info = unpack('vmethod/x4/x4/Vcompressed/Vsize/vnameLength/vextraLength/vcommentLength/x8/Voffset', substr($record, 10, 36));
            $name = substr($this->data, $offset + 46, $info['nameLength']);

            $this->entries[$name] = [
                'method' => $info['method'],
                'compressed' => $info['compressed'],
                'size' => $info['size'],
                'offset' => $info['offset'],
            ];

            $offset += 46 + $info['nameLength'] + $info['extraLength'] + $info['commentLength'];
        }
    }
}
