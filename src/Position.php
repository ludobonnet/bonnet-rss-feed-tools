<?php
/**
 * Position of the signature.
 *
 * @package BeanieRssFeedTools
 */

declare( strict_types=1 );

namespace BeanieRssFeedTools;

enum Position: string {
	case Start = 'start';
	case End   = 'end';
}
