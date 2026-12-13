<?php

namespace Slendium\OcdMariaDbTests\Integration;

use Override;

use Slendium\OcdConformanceTests\BaseTestCase;
use Slendium\OcdConformanceTests\Tests;

use Slendium\OcdMariaDb\Database;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class OcdTest extends BaseTestCase {

	use Tests;

	#[Override]
	protected final function createDatabase(): Database {
		return new Database(MARIA_HOST, MARIA_DBNAME, MARIA_USER, MARIA_PASS); // @phpstan-ignore-line
	}

}
