<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'qrcode' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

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
define( 'AUTH_KEY',         'g]~q+h!8Bw^GMiW(zlUBRDl;R=jX{~rWc?Zv2I8/V[1B;ep @?oek-<SCEJUvQtk' );
define( 'SECURE_AUTH_KEY',  'JV]H;sVU+0Vdq#q7_mrPt=-RJ]bB{(j2g)8Y 1|J}D2DQBjy<a!hbOLL(qdHaNXE' );
define( 'LOGGED_IN_KEY',    'uEm0}oc]G#6V&&3+C=jq_S@s-%=M aYpHT@->S.)195Bs4;1zX~j!jShQ_[AbqZ&' );
define( 'NONCE_KEY',        'X*]!q@[-Deeq`:&,{$@seodZ5r+@m@xtC!NK:apiX6(Q{.tO?r]A0_z0]Tf:H$24' );
define( 'AUTH_SALT',        'XeVGrn[n46wVy GlL[?/+{H/[p9Mx$;^PUk2  h DLgAHKmg!Qi#>w)g]`TkecQW' );
define( 'SECURE_AUTH_SALT', 'ZArWv@y>.u%HUFj7r].Q@^5X19BI($JnD?T?Xs+Dd^3o^Y(w[iLn2(ktt.rAcyj]' );
define( 'LOGGED_IN_SALT',   '&6.,ogdv/BeiKWz_M4p}y?_7VY/[Ap?#v4z>,a;Lwg]iw:~(^sP^f7T+6553k^ud' );
define( 'NONCE_SALT',       'j5)k-D9UJ/ 6V#@%dz7h9s~)mMs#o;yNVMC)Ibd}FNF6e1JwKH4kn~lFQ9W0^JtE' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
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
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* --- SHARED MASTER USER DATABASE VIA MYSQL VIEWS --- */
// wp_users and wp_usermeta are MySQL VIEWs mapped directly to local_raftaar_master

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
