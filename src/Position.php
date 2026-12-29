<?php
/**
 * Position of the signature.
 *
 * @package BonnetRssFeedTools
 */

declare( strict_types=1 );

namespace BonnetRssFeedTools;

enum Position: string {
	case Start = 'start';
	case End   = 'end';
}
