<?php

namespace Tests\Unit;

use App\Support\CampusTime;
use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class PostTextAndDateTest extends TestCase
{
    public function test_preview_decodes_entities_once_and_separates_paragraphs(): void
    {
        $html = '<p>21 &amp; 28 Desember</p><p>A &amp;amp; B</p>';
        $this->assertSame('21 & 28 Desember A &amp; B', HtmlSanitizer::excerpt($html, 145));
    }

    public function test_editor_round_trip_preserves_plain_and_rich_content(): void
    {
        $plain = "Jadwal UAS & seminar\nSenin depan";
        $rich = '<p>Info <strong>penting</strong> bagi mahasiswa</p>';
        $this->assertSame($plain, HtmlSanitizer::forEditor(HtmlSanitizer::clean($plain)));
        $this->assertSame($rich, HtmlSanitizer::forEditor($rich));
    }

    public function test_calendar_range_uses_the_start_and_end_of_wita_days(): void
    {
        [$a, $b] = CampusTime::range('2026-12-21', '2026-12-20');
        $this->assertSame('2026-12-19 16:00:00', $a->utc()->toDateTimeString());
        $this->assertSame('2026-12-21 15:59:59', $b->utc()->toDateTimeString());
        $this->assertNull(CampusTime::day('2026-02-31'));
    }
}
