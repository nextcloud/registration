/*!
 * SPDX-FileCopyrightText: 2021 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { recommended } from '@nextcloud/eslint-config'
import { defineConfig, globalIgnores } from 'eslint/config'
export default defineConfig([
	globalIgnores(['js/', 'tests/']),
	...recommended,
	{
		rules: {
			'no-console': ['off'],
		},
	},
])
