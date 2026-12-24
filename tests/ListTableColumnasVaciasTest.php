<?php
/**
 * ListTableController::get_columns() sin filas devuelve [] en vez de indexar $items[0].
 */

declare(strict_types=1);

namespace Fw\Tests;

use WordpressFramework\Controllers\ListTableController;

class ListTableColumnasVaciasTest extends FrameworkTestCase
{
	public function test_sin_filas_devuelve_array_vacio(): void
	{
		$tabla = new ListTableController();

		self::assertSame( array(), $tabla->get_columns() );
		self::assertSame( array(), $tabla->get_columns( array() ) );
		self::assertSame( array(), $tabla->get_columns( null ) );
	}

	public function test_con_filas_conserva_las_columnas(): void
	{
		$tabla = new ListTableController();

		self::assertSame(
			array( 'id' => 'Id', 'nombre' => 'Nombre' ),
			$tabla->get_columns( array( array( 'id' => 1, 'nombre' => 'Uno' ) ) )
		);
	}

	public function test_print_pre_escapa_html(): void
	{
		self::assertSame( '<pre>&lt;script&gt;x&lt;/script&gt;</pre>', printPre( '<script>x</script>', true ) );
	}
}
