<?php

declare(strict_types=1);

/**
 * The docs frontend is always served at /docs. A "custom domain" setting was
 * once stored and shown but never read by any route, so it is gone: neither
 * the settings class nor the settings screen may offer it.
 */

use Filament\Facades\Filament;
use Livewire\Livewire;
use Magna\Auth\Role;
use Magna\Docs\Filament\Pages\DocsSettingsPage;
use Magna\Docs\Settings\DocsSettings;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

uses(PluginTestCase::class);

beforeEach(function (): void {
    $this->enablePlugin('magna-cms/docs');
});

it('has no custom_domain property on the settings class', function (): void {
    expect(property_exists(DocsSettings::class, 'custom_domain'))->toBeFalse();
});

it('does not offer a custom domain on the settings screen', function (): void {
    $user = User::factory()->create();
    $role = Role::factory()->create();
    $role->grant('panel.access', 'settings.manage');
    $user->assignRole($role);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(DocsSettingsPage::class)
        ->assertFormFieldDoesNotExist('custom_domain')
        ->assertFormFieldExists('site_name')
        ->call('save')
        ->assertHasNoErrors();
});
