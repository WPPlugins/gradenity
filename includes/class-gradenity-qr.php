<?php
/**
 * Local ISO/IEC 18004 SVG QR Code generator (zero external APIs).
 *
 * Supports Byte mode, Error Correction Level L, Versions 1 to 6 (up to 134 bytes).
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_QR
 *
 * Generates crisp, scannable inline SVG QR codes for student worksheet access.
 */
class Gradenity_QR {

	/**
	 * Version specifications for EC Level L:
	 * version => array( size, total_data_codewords, ec_per_block, blocks, alignment_center ).
	 *
	 * @var array
	 */
	private static $versions = array(
		1 => array( 21, 19, 7, 1, 0 ),
		2 => array( 25, 34, 10, 1, 18 ),
		3 => array( 29, 55, 15, 1, 22 ),
		4 => array( 33, 80, 20, 1, 26 ),
		5 => array( 37, 108, 26, 1, 30 ),
		6 => array( 41, 136, 18, 2, 34 ),
	);

	/**
	 * Generates a self-contained SVG QR code string for the given payload.
	 *
	 * @param string $payload    URL or text to encode (max 134 bytes).
	 * @param int    $pixel_size Rendered SVG width and height in pixels.
	 * @param string $dark_hex   Module foreground color hex (default Deep Lake).
	 * @param string $light_hex  Quiet-zone background color hex (default Paper White).
	 * @return string SVG markup or empty string if payload is empty/too long.
	 */
	public static function generate_svg( $payload, $pixel_size = 180, $dark_hex = '#143F35', $light_hex = '#FCFBF7' ) {
		$payload    = (string) $payload;
		$byte_len   = strlen( $payload );
		$pixel_size = max( 64, min( 600, absint( $pixel_size ) ) );

		if ( 0 === $byte_len ) {
			return '';
		}

		$version = self::select_version( $byte_len );

		if ( 0 === $version ) {
			return '';
		}

		$spec       = self::$versions[ $version ];
		$size       = $spec[0];
		$data_total = $spec[1];
		$ec_len     = $spec[2];
		$blocks     = $spec[3];
		$align_pos  = $spec[4];

		$data_codewords = self::encode_byte_data( $payload, $data_total );
		$final_stream   = self::build_interleaved_stream( $data_codewords, $ec_len, $blocks );

		$grid     = array_fill( 0, $size, array_fill( 0, $size, 0 ) );
		$reserved = array_fill( 0, $size, array_fill( 0, $size, false ) );

		self::place_finder_pattern( $grid, $reserved, 0, 0, $size );
		self::place_finder_pattern( $grid, $reserved, 0, $size - 7, $size );
		self::place_finder_pattern( $grid, $reserved, $size - 7, 0, $size );

		if ( $align_pos > 0 ) {
			self::place_alignment_pattern( $grid, $reserved, $align_pos, $align_pos );
		}

		self::place_timing_patterns( $grid, $reserved, $size );
		self::reserve_format_areas( $grid, $reserved, $size );
		self::place_data_bits( $grid, $reserved, $size, $final_stream );

		$best_mask = self::select_best_mask( $grid, $reserved, $size );
		$masked    = self::apply_mask( $grid, $reserved, $size, $best_mask );
		self::place_format_bits( $masked, $size, $best_mask );

		return self::render_svg( $masked, $size, $pixel_size, $dark_hex, $light_hex );
	}

	/**
	 * Selects the smallest QR version (1-6) that fits the payload length in Byte mode.
	 *
	 * @param int $byte_len Payload length in bytes.
	 * @return int Version number (1-6) or 0 if unsupported.
	 */
	private static function select_version( $byte_len ) {
		foreach ( self::$versions as $version => $spec ) {
			$max_bytes = $spec[1] - 2;

			if ( $byte_len <= $max_bytes ) {
				return $version;
			}
		}

		return 0;
	}

	/**
	 * Encodes payload into Byte-mode data codewords with terminator and pad bytes.
	 *
	 * @param string $payload    Input text/URL.
	 * @param int    $data_total Required total data codewords.
	 * @return array Array of integer bytes (0-255).
	 */
	private static function encode_byte_data( $payload, $data_total ) {
		$bits     = array();
		$byte_len = strlen( $payload );

		// Mode indicator: Byte mode (0100).
		self::append_bits( $bits, 4, 4 );
		// Character count indicator (8 bits for versions 1-9).
		self::append_bits( $bits, $byte_len, 8 );

		for ( $i = 0; $i < $byte_len; $i++ ) {
			self::append_bits( $bits, ord( $payload[ $i ] ), 8 );
		}

		$capacity_bits = $data_total * 8;
		$terminator    = min( 4, $capacity_bits - count( $bits ) );

		if ( $terminator > 0 ) {
			self::append_bits( $bits, 0, $terminator );
		}

		$rem = count( $bits ) % 8;

		if ( $rem > 0 ) {
			self::append_bits( $bits, 0, 8 - $rem );
		}

		$codewords = array();
		$bit_count = count( $bits );

		for ( $i = 0; $i < $bit_count; $i += 8 ) {
			$byte = 0;

			for ( $b = 0; $b < 8; $b++ ) {
				$byte = ( $byte << 1 ) | $bits[ $i + $b ];
			}

			$codewords[] = $byte;
		}

		$pad_bytes       = array( 0xEC, 0x11 );
		$pad_idx         = 0;
		$codewords_count = count( $codewords );

		while ( $codewords_count < $data_total ) {
			$codewords[] = $pad_bytes[ $pad_idx % 2 ];
			++$codewords_count;
			++$pad_idx;
		}

		return $codewords;
	}

	/**
	 * Appends an integer's bits (MSB first) to the bit buffer.
	 *
	 * @param array $bits   Bit buffer passed by reference.
	 * @param int   $value  Integer value.
	 * @param int   $length Number of bits to append.
	 * @return void
	 */
	private static function append_bits( &$bits, $value, $length ) {
		for ( $i = $length - 1; $i >= 0; $i-- ) {
			$bits[] = ( $value >> $i ) & 1;
		}
	}

	/**
	 * Splits data into blocks, computes Reed-Solomon EC bytes, and interleaves them.
	 *
	 * @param array $data_codewords Data bytes.
	 * @param int   $ec_len         Error correction codewords per block.
	 * @param int   $blocks         Number of equal-sized blocks (1 or 2).
	 * @return array Final interleaved codeword stream.
	 */
	private static function build_interleaved_stream( $data_codewords, $ec_len, $blocks ) {
		$block_size  = (int) ( count( $data_codewords ) / $blocks );
		$data_blocks = array();
		$ec_blocks   = array();

		for ( $b = 0; $b < $blocks; $b++ ) {
			$slice         = array_slice( $data_codewords, $b * $block_size, $block_size );
			$data_blocks[] = $slice;
			$ec_blocks[]   = self::reed_solomon_remainder( $slice, $ec_len );
		}

		$stream = array();

		for ( $i = 0; $i < $block_size; $i++ ) {
			for ( $b = 0; $b < $blocks; $b++ ) {
				$stream[] = $data_blocks[ $b ][ $i ];
			}
		}

		for ( $i = 0; $i < $ec_len; $i++ ) {
			for ( $b = 0; $b < $blocks; $b++ ) {
				$stream[] = $ec_blocks[ $b ][ $i ];
			}
		}

		return $stream;
	}

	/**
	 * Computes Reed-Solomon error correction codewords over GF(256).
	 *
	 * @param array $data   Data block bytes.
	 * @param int   $ec_len Number of EC codewords to generate.
	 * @return array Array of EC bytes.
	 */
	private static function reed_solomon_remainder( $data, $ec_len ) {
		$gen = array( 1 );

		for ( $i = 0; $i < $ec_len; $i++ ) {
			$gen = self::gf_poly_mul( $gen, array( 1, self::gf_pow( 2, $i ) ) );
		}

		$result = array_fill( 0, $ec_len, 0 );

		foreach ( $data as $byte ) {
			$factor   = $byte ^ array_shift( $result );
			$result[] = 0;

			for ( $j = 0; $j < $ec_len; $j++ ) {
				$result[ $j ] ^= self::gf_mul( $gen[ $j + 1 ], $factor );
			}
		}

		return $result;
	}

	/**
	 * Multiplies two integers in GF(256) modulo 0x11D.
	 *
	 * @param int $x First operand.
	 * @param int $y Second operand.
	 * @return int Product in GF(256).
	 */
	private static function gf_mul( $x, $y ) {
		$z = 0;

		for ( $i = 7; $i >= 0; $i-- ) {
			$z  = ( $z << 1 ) ^ ( ( $z >> 7 ) * 0x11D );
			$z ^= ( ( $y >> $i ) & 1 ) * $x;
		}

		return $z;
	}

	/**
	 * Computes power of a base in GF(256).
	 *
	 * @param int $base Base integer.
	 * @param int $exp  Non-negative exponent.
	 * @return int Result in GF(256).
	 */
	private static function gf_pow( $base, $exp ) {
		$result = 1;

		for ( $i = 0; $i < $exp; $i++ ) {
			$result = self::gf_mul( $result, $base );
		}

		return $result;
	}

	/**
	 * Multiplies two polynomials over GF(256).
	 *
	 * @param array $p First polynomial coefficients.
	 * @param array $q Second polynomial coefficients.
	 * @return array Product polynomial coefficients.
	 */
	private static function gf_poly_mul( $p, $q ) {
		$p_len = count( $p );
		$q_len = count( $q );
		$res   = array_fill( 0, $p_len + $q_len - 1, 0 );

		for ( $i = 0; $i < $p_len; $i++ ) {
			for ( $j = 0; $j < $q_len; $j++ ) {
				$res[ $i + $j ] ^= self::gf_mul( $p[ $i ], $q[ $j ] );
			}
		}

		return $res;
	}

	/**
	 * Places a 7x7 finder pattern and its 1-module quiet separator.
	 *
	 * @param array $grid     Module matrix by reference.
	 * @param array $reserved Function-module mask by reference.
	 * @param int   $top      Top row index.
	 * @param int   $left     Left column index.
	 * @param int   $size     Matrix dimension.
	 * @return void
	 */
	private static function place_finder_pattern( &$grid, &$reserved, $top, $left, $size ) {
		for ( $r = -1; $r <= 7; $r++ ) {
			for ( $c = -1; $c <= 7; $c++ ) {
				$rr = $top + $r;
				$cc = $left + $c;

				if ( $rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size ) {
					continue;
				}

				$is_border = ( $r >= 0 && $r <= 6 && ( 0 === $c || 6 === $c ) ) || ( $c >= 0 && $c <= 6 && ( 0 === $r || 6 === $r ) );
				$is_center = ( $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4 );

				$grid[ $rr ][ $cc ]     = ( $is_border || $is_center ) ? 1 : 0;
				$reserved[ $rr ][ $cc ] = true;
			}
		}
	}

	/**
	 * Places a 5x5 alignment pattern centered at (row, col).
	 *
	 * @param array $grid     Module matrix by reference.
	 * @param array $reserved Function-module mask by reference.
	 * @param int   $row      Center row index.
	 * @param int   $col      Center column index.
	 * @return void
	 */
	private static function place_alignment_pattern( &$grid, &$reserved, $row, $col ) {
		for ( $r = -2; $r <= 2; $r++ ) {
			for ( $c = -2; $c <= 2; $c++ ) {
				$dist                               = max( abs( $r ), abs( $c ) );
				$grid[ $row + $r ][ $col + $c ]     = ( 1 === $dist ) ? 0 : 1;
				$reserved[ $row + $r ][ $col + $c ] = true;
			}
		}
	}

	/**
	 * Places horizontal and vertical alternating timing patterns on row/col 6.
	 *
	 * @param array $grid     Module matrix by reference.
	 * @param array $reserved Function-module mask by reference.
	 * @param int   $size     Matrix dimension.
	 * @return void
	 */
	private static function place_timing_patterns( &$grid, &$reserved, $size ) {
		for ( $i = 8; $i < $size - 8; $i++ ) {
			$bit = ( 0 === $i % 2 ) ? 1 : 0;

			if ( ! $reserved[6][ $i ] ) {
				$grid[6][ $i ]     = $bit;
				$reserved[6][ $i ] = true;
			}

			if ( ! $reserved[ $i ][6] ) {
				$grid[ $i ][6]     = $bit;
				$reserved[ $i ][6] = true;
			}
		}
	}

	/**
	 * Reserves format information modules and places the mandatory dark module.
	 *
	 * @param array $grid     Module matrix by reference.
	 * @param array $reserved Function-module mask by reference.
	 * @param int   $size     Matrix dimension.
	 * @return void
	 */
	private static function reserve_format_areas( &$grid, &$reserved, $size ) {
		for ( $i = 0; $i <= 8; $i++ ) {
			$reserved[8][ $i ] = true;
			$reserved[ $i ][8] = true;
		}

		for ( $i = $size - 8; $i < $size; $i++ ) {
			$reserved[8][ $i ] = true;
			$reserved[ $i ][8] = true;
		}

		$grid[ $size - 8 ][8]     = 1;
		$reserved[ $size - 8 ][8] = true;
	}

	/**
	 * Places interleaved data and EC bits in the standard zig-zag scan order.
	 *
	 * @param array $grid     Module matrix by reference.
	 * @param array $reserved Function-module mask.
	 * @param int   $size     Matrix dimension.
	 * @param array $stream   Interleaved codeword bytes.
	 * @return void
	 */
	private static function place_data_bits( &$grid, $reserved, $size, $stream ) {
		$bit_idx   = 0;
		$total_bit = count( $stream ) * 8;
		$upward    = true;

		for ( $right = $size - 1; $right >= 1; $right -= 2 ) {
			if ( 6 === $right ) {
				$right = 5;
			}

			for ( $vert = 0; $vert < $size; $vert++ ) {
				$row = $upward ? ( $size - 1 - $vert ) : $vert;

				for ( $j = 0; $j < 2; $j++ ) {
					$col = $right - $j;

					if ( $reserved[ $row ][ $col ] ) {
						continue;
					}

					$bit = 0;

					if ( $bit_idx < $total_bit ) {
						$byte = $stream[ (int) ( $bit_idx / 8 ) ];
						$bit  = ( $byte >> ( 7 - ( $bit_idx % 8 ) ) ) & 1;
						++$bit_idx;
					}

					$grid[ $row ][ $col ] = $bit;
				}
			}

			$upward = ! $upward;
		}
	}

	/**
	 * Evaluates all 8 QR mask patterns and selects the one with lowest penalty.
	 *
	 * @param array $grid     Unmasked module matrix.
	 * @param array $reserved Function-module mask.
	 * @param int   $size     Matrix dimension.
	 * @return int Optimal mask pattern (0-7).
	 */
	private static function select_best_mask( $grid, $reserved, $size ) {
		$best_mask    = 0;
		$best_penalty = PHP_INT_MAX;

		for ( $mask = 0; $mask < 8; $mask++ ) {
			$candidate = self::apply_mask( $grid, $reserved, $size, $mask );
			self::place_format_bits( $candidate, $size, $mask );
			$penalty = self::calculate_penalty( $candidate, $size );

			if ( $penalty < $best_penalty ) {
				$best_penalty = $penalty;
				$best_mask    = $mask;
			}
		}

		return $best_mask;
	}

	/**
	 * Applies a standard QR mask pattern (0-7) to non-function modules.
	 *
	 * @param array $grid     Module matrix.
	 * @param array $reserved Function-module mask.
	 * @param int   $size     Matrix dimension.
	 * @param int   $mask     Mask pattern index (0-7).
	 * @return array Masked module matrix.
	 */
	private static function apply_mask( $grid, $reserved, $size, $mask ) {
		$out = $grid;

		for ( $r = 0; $r < $size; $r++ ) {
			for ( $c = 0; $c < $size; $c++ ) {
				if ( $reserved[ $r ][ $c ] ) {
					continue;
				}

				$invert = false;

				switch ( $mask ) {
					case 0:
						$invert = ( 0 === ( $r + $c ) % 2 );
						break;
					case 1:
						$invert = ( 0 === $r % 2 );
						break;
					case 2:
						$invert = ( 0 === $c % 3 );
						break;
					case 3:
						$invert = ( 0 === ( $r + $c ) % 3 );
						break;
					case 4:
						$invert = ( 0 === ( (int) ( $r / 2 ) + (int) ( $c / 3 ) ) % 2 );
						break;
					case 5:
						$invert = ( 0 === ( ( $r * $c ) % 2 ) + ( ( $r * $c ) % 3 ) );
						break;
					case 6:
						$invert = ( 0 === ( ( ( $r * $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) % 2 );
						break;
					case 7:
						$invert = ( 0 === ( ( ( $r + $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) % 2 );
						break;
				}

				if ( $invert ) {
					$out[ $r ][ $c ] ^= 1;
				}
			}
		}

		return $out;
	}

	/**
	 * Writes the 15-bit BCH format information for EC Level L and the chosen mask.
	 *
	 * @param array $grid Module matrix by reference.
	 * @param int   $size Matrix dimension.
	 * @param int   $mask Mask pattern index (0-7).
	 * @return void
	 */
	private static function place_format_bits( &$grid, $size, $mask ) {
		// EC Level L format indicator is 01 (1).
		$data = ( 1 << 3 ) | $mask;
		$rem  = $data << 10;

		for ( $i = 14; $i >= 10; $i-- ) {
			if ( ( $rem >> $i ) & 1 ) {
				$rem ^= ( 0x537 << ( $i - 10 ) );
			}
		}

		$bits = ( ( $data << 10 ) | $rem ) ^ 0x5412;

		$copy1_coords = array(
			array( 8, 0 ),
			array( 8, 1 ),
			array( 8, 2 ),
			array( 8, 3 ),
			array( 8, 4 ),
			array( 8, 5 ),
			array( 8, 7 ),
			array( 8, 8 ),
			array( 7, 8 ),
			array( 5, 8 ),
			array( 4, 8 ),
			array( 3, 8 ),
			array( 2, 8 ),
			array( 1, 8 ),
			array( 0, 8 ),
		);

		$copy2_coords = array(
			array( $size - 1, 8 ),
			array( $size - 2, 8 ),
			array( $size - 3, 8 ),
			array( $size - 4, 8 ),
			array( $size - 5, 8 ),
			array( $size - 6, 8 ),
			array( $size - 7, 8 ),
			array( 8, $size - 8 ),
			array( 8, $size - 7 ),
			array( 8, $size - 6 ),
			array( 8, $size - 5 ),
			array( 8, $size - 4 ),
			array( 8, $size - 3 ),
			array( 8, $size - 2 ),
			array( 8, $size - 1 ),
		);

		for ( $i = 0; $i < 15; $i++ ) {
			$bit = ( $bits >> ( 14 - $i ) ) & 1;

			$grid[ $copy1_coords[ $i ][0] ][ $copy1_coords[ $i ][1] ] = $bit;
			$grid[ $copy2_coords[ $i ][0] ][ $copy2_coords[ $i ][1] ] = $bit;
		}
	}

	/**
	 * Computes penalty score for mask evaluation (adjacent runs + 2x2 blocks + balance).
	 *
	 * @param array $grid Masked matrix.
	 * @param int   $size Matrix dimension.
	 * @return int Penalty score.
	 */
	private static function calculate_penalty( $grid, $size ) {
		$penalty = 0;
		$dark    = 0;

		for ( $r = 0; $r < $size; $r++ ) {
			$row_run = 1;
			$col_run = 1;

			for ( $c = 0; $c < $size; $c++ ) {
				if ( 1 === $grid[ $r ][ $c ] ) {
					++$dark;
				}

				if ( $c > 0 ) {
					if ( $grid[ $r ][ $c ] === $grid[ $r ][ $c - 1 ] ) {
						++$row_run;
						if ( 5 === $row_run ) {
							$penalty += 3;
						} elseif ( $row_run > 5 ) {
							++$penalty;
						}
					} else {
						$row_run = 1;
					}

					if ( $grid[ $c ][ $r ] === $grid[ $c - 1 ][ $r ] ) {
						++$col_run;
						if ( 5 === $col_run ) {
							$penalty += 3;
						} elseif ( $col_run > 5 ) {
							++$penalty;
						}
					} else {
						$col_run = 1;
					}
				}

				if ( $r < $size - 1 && $c < $size - 1 ) {
					$v = $grid[ $r ][ $c ];
					if ( $v === $grid[ $r ][ $c + 1 ] && $v === $grid[ $r + 1 ][ $c ] && $v === $grid[ $r + 1 ][ $c + 1 ] ) {
						$penalty += 3;
					}
				}
			}
		}

		$total    = $size * $size;
		$percent  = ( $dark * 100 ) / $total;
		$penalty += (int) ( abs( $percent - 50 ) / 5 ) * 10;

		return $penalty;
	}

	/**
	 * Renders the final QR matrix as a compact SVG with a 4-module quiet zone.
	 *
	 * @param array  $grid       Final module matrix.
	 * @param int    $size       Matrix dimension.
	 * @param int    $pixel_size Rendered width/height in pixels.
	 * @param string $dark_hex   Foreground hex color.
	 * @param string $light_hex  Background hex color.
	 * @return string SVG markup.
	 */
	private static function render_svg( $grid, $size, $pixel_size, $dark_hex, $light_hex ) {
		$quiet = 4;
		$total = $size + ( $quiet * 2 );
		$paths = array();

		for ( $r = 0; $r < $size; $r++ ) {
			for ( $c = 0; $c < $size; $c++ ) {
				if ( 1 === $grid[ $r ][ $c ] ) {
					$x       = $c + $quiet;
					$y       = $r + $quiet;
					$paths[] = 'M' . $x . ',' . $y . 'h1v1h-1z';
				}
			}
		}

		$dark_color  = sanitize_hex_color( $dark_hex );
		$light_color = sanitize_hex_color( $light_hex );

		if ( empty( $dark_color ) ) {
			$dark_color = '#143F35';
		}

		if ( empty( $light_color ) ) {
			$light_color = '#FCFBF7';
		}

		$path_data = implode( '', $paths );

		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" role="img" aria-label="%3$s"><rect width="%1$d" height="%1$d" fill="%4$s"/><path d="%5$s" fill="%6$s"/></svg>',
			$total,
			$pixel_size,
			esc_attr__( 'Worksheet access QR code', 'gradenity' ),
			esc_attr( $light_color ),
			esc_attr( $path_data ),
			esc_attr( $dark_color )
		);
	}
}
