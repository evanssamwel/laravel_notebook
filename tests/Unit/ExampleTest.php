<?php

namespace Tests\Unit;

use App\Services\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_html_sanitizer_preserves_safe_formatting_and_strips_scripts(): void
    {
        $sanitizer = new HtmlSanitizer;

        $dirty = '<p>Hello <strong>world</strong></p><script>alert(1)</script><img src="javascript:evil()" onerror="alert(2)"><img src="/storage/uploads/1/photo.png" alt="Sunset">';
        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringContainsString('<p>Hello <strong>world</strong></p>', $clean);
        $this->assertStringContainsString('/storage/uploads/1/photo.png', $clean);
        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }
}
