<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\SafeHtml;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Contract texts from the visual editor keep only text formatting.
 */
final class SafeHtmlTest extends TestCase
{
    #[Test]
    public function formatting_stays_and_everything_else_goes(): void
    {
        $this->assertSame(
            '<h2>Cláusula 1</h2><p><strong>Locatário</strong> {{motorista_nome}}</p><ul><li>um</li></ul>',
            SafeHtml::clean('<h2 class="x">Cláusula 1</h2><p onclick="alert(1)"><strong style="color:red">Locatário</strong> {{motorista_nome}}</p><ul><li>um</li></ul>'),
        );
        $this->assertSame('<p>texto link</p>', SafeHtml::clean('<p>texto <a href="javascript:alert(1)">link</a></p><script>alert(1)</script><!-- x -->'));
        $this->assertSame('<p>a</p>', SafeHtml::clean('<p>a</p><iframe src="https://x"></iframe><style>p{}</style>'));
        $this->assertSame('', SafeHtml::clean('   '));
    }
}
