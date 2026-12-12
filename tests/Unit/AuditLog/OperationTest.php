<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Registration\Tests\Unit\AuditLog;

use ChristophWurst\Nextcloud\Testing\TestCase;
use OCA\Registration\AuditLog\Operation;
use OCP\Log\Audit\CriticalActionPerformedEvent;

class OperationTest extends TestCase {

	public function testOperationIdsMatchServerFormat(): void {
		foreach (Operation::cases() as $operation) {
			$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
		}
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::SettingsUpdated->event('Message %s', ['changedKeys' => 'alice']);

		$this->assertSame('Message %s', $event->getLogMessage());
		$this->assertSame(['changedKeys' => 'alice'], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		$this->assertOperation(Operation::SettingsUpdated, $event);
	}

	public function testNullParameterBecomesEmptyString(): void {
		$event = Operation::SettingsUpdated->event('Message %s', ['changedKeys' => null]);

		$this->assertSame(['changedKeys' => ''], $event->getParameters());
	}

	private function assertOperation(Operation $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}

}
