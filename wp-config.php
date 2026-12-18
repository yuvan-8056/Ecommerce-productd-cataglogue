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
define( 'DB_NAME', 'mywordpress' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', '' );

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
define( 'AUTH_KEY',         '72-!-%_.}&p;SZ3GcV]F|qE.C:r+=vH:B-(rJq5.Y!_[z 3*!,UWJA,,>hypOD6$' );
define( 'SECURE_AUTH_KEY',  'bTOShgP$bH%r7<%K:q9&OoI:S3PzoCt*VA0PS|{qk47.&O6)ZtIn}q~2vwX)=nfv' );
define( 'LOGGED_IN_KEY',    'DlmUHjQnOq]<B{J`%[v;WA> kUMrXq pT+.+Tx!2ruA>$f}34hnnQ`2u`u>u!/>=' );
define( 'NONCE_KEY',        '!3`9(o,KRSY!/p=bZu@p_q;)xh qr`rPpcQOR>]x8W!37ACOr:yvoJJTY+a&ii4u' );
define( 'AUTH_SALT',        '5f4QK|0Q$%FC4c29*_xd%<Ym6pv)$*(9Bl8% $M3t#c&EG}a:o8y.f>tL1Yeo&LC' );
define( 'SECURE_AUTH_SALT', '*1m]O)77 xSCZb!;h8A7LwQiE2F*/d&<Pki$%)YYXhmeC@GzNAC >O78QKrMf&,r' );
define( 'LOGGED_IN_SALT',   'i[S)AjK%qnoDEIv8Dm+#!d^#L<4?[hUrd-b8,Wta{I$(<!gpTdZCT#z~Ve!(P$`S' );
define( 'NONCE_SALT',       's2c]d(w 8}_L9L3U{jNTJ+]6gStE;r%`Jgu)[25^4:0!D*yoAy|*X:b]VUFrd$+Z' );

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



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
