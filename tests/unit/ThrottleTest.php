<?php
/**
 * @author Semih Serhat Karakaya <karakayasemi@itu.edu.tr>
 * @author Michael Usher <michael.usher@aarnet.edu.au>
 *
 * @copyright Copyright (c) 2018, ownCloud GmbH
 * Modified by BW-Tech GmbH for owncloud.online (PHP 8.4).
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

namespace OCA\BruteForceProtection\Tests;

use OCA\BruteForceProtection\Db\FailedLinkAccessMapper;
use OCA\BruteForceProtection\Db\FailedLoginAttemptMapper;
use OCA\BruteForceProtection\Throttle;
use OCA\BruteForceProtection\BruteForceProtectionConfig;
use OCA\BruteForceProtection\Exceptions\LinkAuthException;
use OCO\Security\Bruteforce\TooManyAttemptsException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IL10N;
use OCP\ILogger;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class ThrottleTest extends TestCase {
	/** @var Throttle */
	private $throttle;

	/** @var MockObject | FailedLoginAttemptMapper */
	private $loginAttemptMapper;

	/** @var MockObject | FailedLinkAccessMapper */
	private $linkAccessMapper;

	/** @var MockObject | BruteForceProtectionConfig */
	private $configMock;

	/** @var MockObject | IL10N */
	private $lMock;
	
	/** @var MockObject | ILogger */
	private $loggerMock;

	/** @var MockObject | ITimeFactory */
	private $timeFactoryMock;

	public function setUp(): void {
		parent::setUp();

		$this->loginAttemptMapper = $this->createMock(FailedLoginAttemptMapper::class);
		$this->linkAccessMapper = $this->createMock(FailedLinkAccessMapper::class);
		$this->lMock = $this->createMock(IL10N::class);
		// IL10N::t() liefert in Produktion immer einen String; ohne diesen Stub
		// gäbe der Mock null zurück und das landete als Exception-Message ->
		// "Passing null to Exception::__construct" ist unter PHP 8.4 deprecated.
		$this->lMock->method('t')
			->willReturnCallback(static function ($text, $params = []) {
				return \vsprintf($text, (array)$params);
			});
		$this->lMock->method('n')
			->willReturnCallback(static function ($singular, $plural, $count) {
				return \str_replace('%n', (string)$count, $count === 1 ? $singular : $plural);
			});
		$this->loggerMock = $this->createMock(ILogger::class);
		$this->timeFactoryMock = $this->createMock(ITimeFactory::class);
		$this->configMock = $this->createMock(BruteForceProtectionConfig::class);

		$this->throttle = new Throttle(
			$this->loginAttemptMapper,
			$this->linkAccessMapper,
			$this->configMock,
			$this->lMock,
			$this->loggerMock,
			$this->timeFactoryMock
		);
	}

	/**
	 * @dataProvider bruteForceForLoginTestData
	 * @param int $lastAttempt
	 * @param int $attemptCount
	 * @param int $banPeriod
	 * @param int $failTolerance
	 * @param int $time
	 * @param int $remaining
	 * @param string $wait
	 */
	public function testApplyBruteForcePolicy($lastAttempt, $attemptCount, $banPeriod, $failTolerance, $time, $remaining, $wait) {
		$this->expectException(\OC\User\LoginException::class);
		$this->expectExceptionMessage("Too many failed login attempts. Try again in  $wait.");

		$this->loginAttemptMapper->expects($this->once())
			->method('getLastFailedLoginAttemptTimeForUidIpCombination')
			->with('test', '192.168.1.1')
			->will($this->returnValue($lastAttempt));
		$this->loginAttemptMapper->expects($this->once())
			->method('getFailedLoginCountForUidIpCombination')
			->with('test', '192.168.1.1')
			->will($this->returnValue($attemptCount));
		$this->configMock->expects($this->once())
			->method('getBruteForceProtectionBanPeriod')
			->will($this->returnValue($banPeriod));
		$this->configMock->expects($this->once())
			->method('getBruteForceProtectionFailTolerance')
			->will($this->returnValue($failTolerance));
		$this->timeFactoryMock->expects($this->once())
			->method('getTime')
			->will($this->returnValue($time));
		$this->throttle->applyBruteForcePolicyForLogin('test', '192.168.1.1');
	}
	public function bruteForceForLoginTestData() {
		// Letzter Versuch, Versuche, Sperrdauer, Toleranz, Uhrzeit, Restzeit, Hinweis
		return [
			[5, 5, 10, 4, 14, 1, '1 minute'],
			[0, 3, 300, 2, 250, 50, '1 minute'],
			[1000, 3, 300, 3, 1100, 200, '4 minutes'],
			[1000, 3, 7200, 3, 1001, 7199, '2 hours'],
		];
	}

	/**
	 * @dataProvider bruteForceForLoginTestData
	 * @param int $lastAttempt
	 * @param int $attemptCount
	 * @param int $banPeriod
	 * @param int $failTolerance
	 * @param int $time
	 * @param int $remaining
	 * @param string $wait
	 */
	public function testApplyBruteForcePolicyForLinkShare($lastAttempt, $attemptCount, $banPeriod, $failTolerance, $time, $remaining, $wait) {
		$this->linkAccessMapper->expects($this->once())
			->method('getLastFailedAccessTimeForTokenIpCombination')
			->with('test', '192.168.1.1')
			->will($this->returnValue($lastAttempt));
		$this->linkAccessMapper->expects($this->once())
			->method('getFailedAccessCountForTokenIpCombination')
			->with('test', '192.168.1.1')
			->will($this->returnValue($attemptCount));
		$this->configMock->expects($this->once())
			->method('getBruteForceProtectionBanPeriod')
			->will($this->returnValue($banPeriod));
		$this->configMock->expects($this->once())
			->method('getBruteForceProtectionFailTolerance')
			->will($this->returnValue($failTolerance));
		$this->timeFactoryMock->expects($this->once())
			->method('getTime')
			->will($this->returnValue($time));
		try {
			$this->throttle->applyBruteForcePolicyForLinkShare('test', '192.168.1.1');
			$this->fail('The link is not locked');
		} catch (LinkAuthException $e) {
			$this->assertSame("Too many failed attempts. Try again in  $wait.", $e->getMessage());
			// Daraus macht der Kern 429 mit Retry-After
			$this->assertInstanceOf(TooManyAttemptsException::class, $e->getPrevious());
			$this->assertSame($remaining, $e->getPrevious()->getRetryAfter());
			$this->assertSame('share_password', $e->getPrevious()->getAction());
		}
	}

	public function providesNoLock() {
		return [
			'no failed attempt' => [null, 0, 1000],
			'too few failed attempts' => [990, 2, 1000],
			'ban period just over' => [700, 3, 1000],
			'ban period long over' => [10, 3, 1000],
		];
	}

	/**
	 * @dataProvider providesNoLock
	 */
	public function testNoLock($lastAttempt, $attemptCount, $time) {
		$this->loginAttemptMapper->method('getLastFailedLoginAttemptTimeForUidIpCombination')->willReturn($lastAttempt);
		$this->loginAttemptMapper->method('getFailedLoginCountForUidIpCombination')->willReturn($attemptCount);
		$this->linkAccessMapper->method('getLastFailedAccessTimeForTokenIpCombination')->willReturn($lastAttempt);
		$this->linkAccessMapper->method('getFailedAccessCountForTokenIpCombination')->willReturn($attemptCount);
		$this->configMock->method('getBruteForceProtectionBanPeriod')->willReturn(300);
		$this->configMock->method('getBruteForceProtectionTimeThreshold')->willReturn(60);
		$this->configMock->method('getBruteForceProtectionFailTolerance')->willReturn(3);
		$this->timeFactoryMock->method('getTime')->willReturn($time);

		$this->throttle->applyBruteForcePolicyForLogin('test', '192.168.1.1');
		$this->throttle->applyBruteForcePolicyForLinkShare('test', '192.168.1.1');
		$this->assertSame(0, $this->throttle->getRemainingBanTimeForLogin('test', '192.168.1.1'));
	}
}
