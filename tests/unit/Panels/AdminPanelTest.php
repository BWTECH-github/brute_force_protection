<?php
/**
 * @copyright Copyright (c) 2026, BW-Tech GmbH
 * @license GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation; either version 2 of the License, or (at your option)
 * any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE.  See the GNU General Public License for
 * more details.
 *
 * You should have received a copy of the GNU General Public License along
 * with this program; if not, write to the Free Software Foundation, Inc.,
 * 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
 *
 */

namespace OCA\BruteForceProtection\Tests\Panels;

use OCA\BruteForceProtection\BruteForceProtectionConfig;
use OCA\BruteForceProtection\Panels\AdminPanel;
use OCP\IRequest;
use Test\TestCase;

class AdminPanelTest extends TestCase {
	public function testShowsTheSettingsAndTheAddress(): void {
		$config = $this->createMock(BruteForceProtectionConfig::class);
		$config->method('getBruteForceProtectionConfigs')->willReturn([
			'bruteForceProtectionTimeThreshold' => 61,
			'bruteForceProtectionFailTolerance' => 4,
			'bruteForceProtectionBanPeriod' => 299,
		]);
		$request = $this->createMock(IRequest::class);
		$request->method('getRemoteAddress')->willReturn('2001:db8::1<b>');

		$html = (new AdminPanel($config, $request))->getPanel()->fetchPage();

		$this->assertStringContainsString('coming from the address 2001:db8::1&lt;b&gt;. If that', $html);
		foreach (['bfp-threshold-time' => 61, 'bfp-fail-tolerance' => 4, 'bfp-ban-period' => 299] as $id => $value) {
			$this->assertMatchesRegularExpression('/id="' . $id . '"[^>]* value="' . $value . '"/', $html);
		}
	}
}
