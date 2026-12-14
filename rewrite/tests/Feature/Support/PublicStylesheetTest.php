<?php

namespace Tests\Feature\Support;

use Tests\TestCase;

class PublicStylesheetTest extends TestCase
{
    private function stylesheet(): string
    {
        return (string) file_get_contents(resource_path('css/public.css'));
    }

    /**
     * @return array<string, string>
     */
    private function rules(string $stylesheet): array
    {
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $stylesheet, $matches, PREG_SET_ORDER);

        $rules = [];

        foreach ($matches as $match) {
            foreach (explode(',', $match[1]) as $selector) {
                $rules[trim($selector)] = $match[2];
            }
        }

        return $rules;
    }

    public function test_small_phones_get_a_tighter_single_column_layout(): void
    {
        $stylesheet = $this->stylesheet();

        $this->assertStringContainsString('@media (max-width: 480px)', $stylesheet);
        $this->assertStringContainsString('@media (max-width: 640px)', $stylesheet);

        preg_match(
            '/@media \(max-width: 480px\) \{(.*?)\n\}/s',
            $stylesheet,
            $smallPhone,
        );

        $this->assertNotEmpty($smallPhone, 'Expected a max-width 480px media query.');

        $rules = $this->rules($smallPhone[1]);

        foreach (['.gu-invitation-cover', '.gu-invitation-section'] as $selector) {
            $this->assertArrayHasKey($selector, $rules);
            $this->assertStringContainsString('padding-right: 1rem;', $rules[$selector]);
            $this->assertStringContainsString('padding-left: 1rem;', $rules[$selector]);
        }

        preg_match(
            '/@media \(max-width: 640px\) \{(.*?)\n\}/s',
            $stylesheet,
            $mobile,
        );

        $this->assertNotEmpty($mobile, 'Expected a max-width 640px media query.');

        $mobileRules = $this->rules($mobile[1]);

        foreach ([
            '.gu-invitation .gu-gift-accounts',
            '.gu-invitation .gu-wishlist',
        ] as $selector) {
            $this->assertArrayHasKey($selector, $mobileRules);
            $this->assertStringContainsString('grid-template-columns: 1fr;', $mobileRules[$selector]);
        }
    }

    public function test_long_content_can_shrink_inside_narrow_grid_cards(): void
    {
        $rules = $this->rules($this->stylesheet());

        foreach ([
            '.gu-couple-card',
            '.gu-event-card',
            '.gu-gallery-item',
            '.gu-wish',
            '.gu-wishlist-item',
        ] as $selector) {
            $this->assertArrayHasKey($selector, $rules);
            $this->assertStringContainsString('min-width: 0;', $rules[$selector]);
        }

        foreach ([
            '.gu-invitation h1',
            '.gu-personal-greeting',
            '.gu-couple-card h3',
            '.gu-event-card h3',
            '.gu-couple-card p:not(.gu-eyebrow)',
            '.gu-event-card p',
            '.gu-event-time',
            '.gu-closing-names',
            '.gu-gallery-item figcaption',
            '.gu-gift-card',
            '.gu-wish',
            '.gu-wishlist-name',
        ] as $selector) {
            $this->assertArrayHasKey($selector, $rules);
            $this->assertStringContainsString('overflow-wrap: anywhere;', $rules[$selector]);
        }
    }

    public function test_coarse_pointers_get_touch_sized_rsvp_labels(): void
    {
        preg_match(
            '/@media \(pointer: coarse\) \{(.*?)\n\}/s',
            $this->stylesheet(),
            $coarsePointer,
        );

        $this->assertNotEmpty($coarsePointer, 'Expected a pointer coarse media query.');

        $rules = $this->rules($coarsePointer[1]);

        foreach (['.gu-rsvp-choices label', '.gu-rsvp-check'] as $selector) {
            $this->assertArrayHasKey($selector, $rules);
            $this->assertStringContainsString('min-height: 2.75rem;', $rules[$selector]);
        }
    }
}
