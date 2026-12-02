<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser;

use Drupal\app_log\Browser\BrowserLogSettings;
use Drupal\app_log\Exception\InvalidSettingException;
use Drupal\Core\Site\Settings;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(BrowserLogSettings::class)]
final class BrowserLogSettingsTest extends UnitTestCase {

  public function testFromSettings(): void {
    $settings = new Settings(['app_log_browser_enabled' => TRUE, 'app_log_browser_limit' => 5]);

    self::assertEquals(new BrowserLogSettings(enabled: TRUE, limit: 5), BrowserLogSettings::fromSettings($settings));
  }

  public function testDefaults(): void {
    self::assertEquals(new BrowserLogSettings(), BrowserLogSettings::fromSettings(new Settings([])));
  }

  public function testWrapsTypeError(): void {
    $this->expectException(InvalidSettingException::class);

    BrowserLogSettings::fromSettings(new Settings(['app_log_browser_enabled' => '1']));
  }

  public function testRejectsLimitOfWrongType(): void {
    $this->expectException(InvalidSettingException::class);

    BrowserLogSettings::fromSettings(new Settings(['app_log_browser_limit' => '30']));
  }

}
