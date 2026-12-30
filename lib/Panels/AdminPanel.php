<?php
/**
 * @author Semih Serhat Karakaya <karakayasemi@itu.edu.tr>
 * @author Michael Usher <michael.usher@aarnet.edu.au>
 *
 * @copyright Copyright (c) 2018, ownCloud GmbH
 * @license AGPL-3.0
 *
 * This code is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License, version 3,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License, version 3,
 * along with this program.  If not, see <http://www.gnu.org/licenses/>
 *
 * @copyright Copyright (c) 2026, BW-Tech GmbH
 *
 * Modified by BW-Tech GmbH on 2026-12-30.
 * Changes:
 *   - show the address the server sees
 *   - Bundle expanded SaaS apps for 11.0.3
 */

namespace OCA\BruteForceProtection\Panels;

use OCA\BruteForceProtection\BruteForceProtectionConfig;
use OCP\IRequest;
use OCP\Settings\ISettings;
use OCP\Template;

class AdminPanel implements ISettings {
	/** @var BruteForceProtectionConfig */
	private $config;

	/** @var IRequest */
	private $request;

	public function __construct(BruteForceProtectionConfig $config, IRequest $request) {
		$this->config = $config;
		$this->request = $request;
	}

	public function getPanel() {
		$params = $this->config->getBruteForceProtectionConfigs();
		$tmpl = new Template('brute_force_protection', 'settings-admin');
		foreach ($params as $key => $value) {
			$tmpl->assign($key, $value);
		}
		$tmpl->assign('address', $this->request->getRemoteAddress());
		return $tmpl;
	}

	public function getSectionID() {
		return 'security';
	}

	public function getPriority() {
		return 100;
	}
}
