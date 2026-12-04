<?php

declare(strict_types=1);

namespace Naluz\Tests\Http;

use App\Models\User;
use Naluz\Tests\TestCase;

/**
 * On a phone the signed-in app bar has no room for its links, so they sit behind a Menu button. The widths themselves are CSS; what is
 * checked here is that the menu offers the same places as the wide bar, to the same people.
 */
final class PhoneMenuTest extends TestCase
{
    public function testTheMenuOffersTheSignedInPlacesAndSignOut(): void
    {
        $this->signIn($this->makeUser());
        $menu = $this->menu('/dashboard');

        foreach (['/dashboard', '/account/billing', '/account'] as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $menu, $href);
        }
        $this->assertStringNotContainsString('href="/admin"', $menu, 'not an administrator');
        $this->assertMatchesRegularExpression('#<form method="post" action="/logout">\s*<input[^>]+name="_token"#', $menu);
        $this->assertStringContainsString('aria-label="Menu"', $menu);
    }

    public function testAnAdministratorAlsoGetsTheAdminLink(): void
    {
        $admin = new User();
        $admin->forceFill(['name' => 'Boss', 'email' => 'boss@example.com', 'password' => 'correct horse', 'is_admin' => true])->save();
        $this->signIn($admin);

        $this->assertStringContainsString('href="/admin"', $this->menu('/dashboard'));
    }

    private function menu(string $uri): string
    {
        $html = (string) $this->get($uri)->getBody();
        $this->assertSame(1, preg_match('#<details class="app-menu">.*?</details>#s', $html, $m), 'the app bar has one phone menu');
        return $m[0];
    }
}
