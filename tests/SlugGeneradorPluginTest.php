<?php
/**
 * Generador de plugins: el slug (carpeta dentro de WP_PLUGIN_DIR) solo usa [a-z0-9-].
 * Los nombres normales conservan el mismo slug que strToSlug().
 */

declare(strict_types=1);

namespace Fw\Tests;

use Brain\Monkey\Functions;
use Fw\Structures\BasePlugin;

class SlugGeneradorPluginTest extends FrameworkTestCase
{
	/** @var array<int, string> */
	private array $creadas = array();

	protected function setUp(): void
	{
		parent::setUp();
		Functions\when( 'get_plugins' )->justReturn( array() );
	}

	protected function tearDown(): void
	{
		foreach ( $this->creadas as $dir ) {
			$this->rmrf( $dir );
		}
		$this->creadas = array();
		parent::tearDown();
	}

	private function rmrf( string $dir ): void
	{
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$it = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $it as $f ) {
			$f->isDir() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
		}
		rmdir( $dir );
	}

	/**
	 * Ejecuta buildBasePlugin y devuelve el slug de la carpeta creada dentro de WP_PLUGIN_DIR.
	 */
	private function crear( string $nombre ): ?string
	{
		$antes = $this->carpetas();
		$ok    = BasePlugin::buildBasePlugin(
			array(
				'pluginName'  => $nombre,
				'pluginUri'   => '',
				'description' => '',
				'version'     => '1.0.0',
				'author'      => '',
				'authorUri'   => '',
			)
		);
		$nuevas = array_values( array_diff( $this->carpetas(), $antes ) );
		foreach ( $nuevas as $n ) {
			$this->creadas[] = WP_PLUGIN_DIR . '/' . $n;
		}
		if ( count( $nuevas ) === 1 ) {
			self::assertFileExists( WP_PLUGIN_DIR . '/' . $nuevas[0] . '/' . $nuevas[0] . '.php' );
		}
		if ( ! $ok ) {
			self::assertSame( array(), $nuevas, 'falló pero creó carpetas' );
			return null;
		}
		self::assertCount( 1, $nuevas );

		return $nuevas[0];
	}

	public function test_nombres_normales_conservan_el_slug(): void
	{
		foreach ( array( 'Mi Plugin', 'Proyectos IngeUrbe', 'cvip-extra-wpfw', 'Tienda 2026' ) as $nombre ) {
			$slug = strToSlug( $nombre );
			self::assertSame( $slug, trim( (string) preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $slug ) ), '-' ), $nombre );
		}
	}

	/**
	 * @return array<int, string>
	 */
	private function carpetas(): array
	{
		$lista = scandir( WP_PLUGIN_DIR );

		return is_array( $lista ) ? $lista : array();
	}

	public function test_el_slug_no_puede_salir_de_wp_plugin_dir(): void
	{
		$antes = $this->carpetas();
		$slug  = $this->crear( '../../etc/wpfw slug' );

		self::assertNotNull( $slug );
		self::assertMatchesRegularExpression( '/^[a-z0-9-]+$/', (string) $slug );
		self::assertSame( 'etc-wpfw-slug', $slug );
		self::assertContains( (string) $slug, $this->carpetas() );
		self::assertStringNotContainsString( '/', (string) $slug );
		self::assertStringNotContainsString( '..', (string) $slug );
	}

	public function test_rutas_absolutas_y_separadores_quedan_dentro_de_wp_plugin_dir(): void
	{
		foreach ( array( '/tmp/wpfw-abs', '..\\wpfw-win', '....//wpfw', '..' ) as $nombre ) {
			$slug = $this->crear( $nombre );
			if ( $slug === null ) {
				self::assertSame( '..', $nombre );
				continue;
			}
			self::assertMatchesRegularExpression( '/^[a-z0-9-]+$/', $slug, $nombre );
			self::assertSame( WP_PLUGIN_DIR . '/' . $slug, dirname( WP_PLUGIN_DIR . '/' . $slug ) . '/' . basename( $slug ) );
		}
	}

	public function test_slug_vacio_no_crea_nada(): void
	{
		$antes = $this->carpetas();
		self::assertNull( $this->crear( '../..' ) );
		self::assertSame( $antes, $this->carpetas() );
	}

	public function test_nombre_normal_crea_la_carpeta_de_siempre(): void
	{
		$nombre = 'Prueba Slug Normal ' . bin2hex( random_bytes( 3 ) );
		$slug   = strToSlug( $nombre );

		self::assertSame( $slug, $this->crear( $nombre ) );
	}
}
