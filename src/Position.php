<?php
/**
 * Position of the signature.
 *
 * @package RssFeedTools
 */

declare( strict_types=1 );

namespace RssFeedTools;

enum Position: string {
	case Start = 'start';
	case End   = 'end';
}
