<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://wordpress.org/documentation/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'woocomdemo' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '(dK72Id*$?=D*?B15L.|$nxEuzHoF|ercGP89{JF{H/hD*ML4WNUi2uxQrdR[:$@' );
define( 'SECURE_AUTH_KEY',  '1R6!laIH]cz$ub|G<u(yf.J]OL_1l:>kDoeF:Lr1K(@e7q|XgQ7w*7].f2gj8]6i' );
define( 'LOGGED_IN_KEY',    '6586eGM3Rqz-w|&l7Pg9.iO><SF*ZTCKeE}5&*|GZu8i Zz&QSOBJg!FYk2Cu6[x' );
define( 'NONCE_KEY',        ';9KrR{;S`W`K`d[k3W|3CF35w8Vyn0y{ll+-4tx`>f!f1+EJcv%XCVue{~&iDkFP' );
define( 'AUTH_SALT',        'q6-FSpGA1z]~JlDEI4hN|NsXD4m:[#==B?m^g>sgzGhm]}H$lUoJQ]V,M]QH1vZT' );
define( 'SECURE_AUTH_SALT', 'o7bK%~?GwDS!pqjg:(TPH=0I]7GK[ST&U^9Q@?u1n([bHkHym~g}riN#jh 7ob%&' );
define( 'LOGGED_IN_SALT',   'Llxz|(lKjuj?AT%l$p]+J`MTI1>*P0]@#3mI0=1,kKVAa1,?7,,/Hp=SoY&[co>Y' );
define( 'NONCE_SALT',       'srv)I`}DE:(|Ya0Gcg AvI3g7CQIP!&hKTGjc)VO:/oT5)o~?0A8iab$*k&Mlw.^' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/documentation/article/debugging-in-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
