<?php

namespace App\Services;

use Carbon\Carbon;

class TicketBitmapRenderer
{
    private const CANVAS_WIDTH = 576; // 80mm a 203 DPI
    private const PADDING_X = 0;
    private const PADDING_Y = 0;

    /**
     * Renderiza un comprobante a un archivo PNG temporal usando fuente TrueType.
     *
     * @param  object    $comprobante
     * @param  object    $formatter
     * @param  callable  $calcularDigitos
     * @param  int       $fontSize
     * @return string    Ruta al archivo PNG temporal generado
     */
    public function render($comprobante, $formatter, callable $calcularDigitos, int $fontSize = 16): string
    {
        $fontPath = $this->resolveFontPath();
        $fontSize = max(8, min(48, $fontSize));
        $lineHeight = (int) ceil($fontSize * 1.35);

        $rawLines = $this->buildLines($comprobante, $formatter, $calcularDigitos);
        $wrappedLines = $this->wrapLines($rawLines, $fontPath, $fontSize);

        $height = (count($wrappedLines) * $lineHeight) + (self::PADDING_Y * 2);
        $height = max($height, 50);

        $img = imagecreatetruecolor(self::CANVAS_WIDTH, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        $y = self::PADDING_Y + $fontSize;
        foreach ($wrappedLines as [$align, $text]) {
            if ($text !== '') {
                $x = self::PADDING_X;
                if ($align === 'center') {
                    $box = imagettfbbox($fontSize, 0, $fontPath, $text);
                    $textWidth = abs($box[2] - $box[0]);
                    $x = (int) max(self::PADDING_X, (self::CANVAS_WIDTH - $textWidth) / 2);
                }
                imagettftext($img, $fontSize, 0, $x, $y, $black, $fontPath, $text);
            }
            $y += $lineHeight;
        }

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ticket_' . uniqid('', true) . '.png';
        imagepng($img, $tmpPath);
        imagedestroy($img);

        return $tmpPath;
    }

    public function getFontName(): string
    {
        return basename($this->resolveFontPath());
    }

    private function resolveFontPath(): string
    {
        $candidates = [
            'C:\\Windows\\Fonts\\Courier_Condensed_Regular.ttf',
            'C:\\Windows\\Fonts\\consola.ttf',
            'C:\\Windows\\Fonts\\cour.ttf',
            'C:\\Windows\\Fonts\\lucon.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new \RuntimeException('No se encontró ninguna fuente TrueType (.ttf) en C:\\Windows\\Fonts.');
    }

    private function wrapLines(array $lines, string $fontPath, int $fontSize): array
    {
        $maxWidth = self::CANVAS_WIDTH - (self::PADDING_X * 2);
        $result = [];

        foreach ($lines as [$align, $text]) {
            if ($text === '') {
                $result[] = [$align, ''];
                continue;
            }

            $box = imagettfbbox($fontSize, 0, $fontPath, $text);
            if (abs($box[2] - $box[0]) <= $maxWidth) {
                $result[] = [$align, $text];
                continue;
            }

            $words = explode(' ', $text);
            $current = '';
            foreach ($words as $word) {
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                $cBox = imagettfbbox($fontSize, 0, $fontPath, $candidate);
                if (abs($cBox[2] - $cBox[0]) <= $maxWidth) {
                    $current = $candidate;
                } else {
                    if ($current !== '') {
                        $result[] = [$align, $current];
                    }
                    $current = $word;
                }
            }
            if ($current !== '') {
                $result[] = [$align, $current];
            }
        }

        return $result;
    }

    private function buildLines($comprobante, $formatter, callable $calcularDigitos): array
    {
        $lines = [];

        if (($comprobante->tipoDoc ?? '') === '00') {
            $lines[] = ['center', ''];
        } else {
            $lines[] = ['center', strtoupper($comprobante->companyRazonSocial ?? '')];
            $lines[] = ['center', 'RUC: ' . ($comprobante->companyRuc ?? '')];
            $lines[] = ['center', strtoupper('PUNTO PARTIDA: ' . ($comprobante->companyAddressDireccion ?? ''))];
        }

        $lines[] = ['left', ''];
        $lines[] = ['left', 'FECHA : ' . Carbon::parse($comprobante->fechaEmision)->format('d-m-Y')];
        $lines[] = ['left', strtoupper(($comprobante->tipoDoc_name ?? '') . ' ' . ($comprobante->serie ?? '') . '-' . str_pad($comprobante->correlativo ?? 0, 8, '0', STR_PAD_LEFT))];
        $lines[] = ['left', '--------------------------------'];
        $lines[] = ['left', strtoupper('COD.CLTE: ' . str_pad($comprobante->cliente_id ?? 0, 8, '0', STR_PAD_LEFT) . ' ' . ($comprobante->tipo_doc->tipo_documento ?? 'DOC') . ': ' . ($comprobante->clientNumDoc ?? ''))];
        $lines[] = ['left', 'NOMBRE Y APELLIDOS:'];
        $lines[] = ['left', strtoupper($comprobante->clientRazonSocial ?? '')];
        $lines[] = ['left', 'DOMICILIO DE ENTREGA:'];
        $lines[] = ['left', strtoupper($comprobante->clientDireccion ?? '')];
        $lines[] = ['left', strtoupper('VENDEDOR: ' . str_pad($comprobante->vendedor_id ?? 0, 3, '0', STR_PAD_LEFT) . ' ' . ($comprobante->vendedor->name ?? ''))];

        $nroSecuencia = $comprobante->cliente->padron->nro_secuencia ?? 0;
        $lines[] = ['left', 'RUTA: ' . str_pad($comprobante->ruta_id ?? 0, 4, '0', STR_PAD_LEFT) . '  SEC.: ' . str_pad($nroSecuencia, 5, '0', STR_PAD_LEFT)];
        $lines[] = ['left', 'FORMA DE PAGO : CONTADO'];
        $lines[] = ['left', 'ARTICULO    CANTIDAD   PRECIO   IMPORTE'];
        $lines[] = ['left', '---------------------------------------'];
        $lines[] = ['left', ''];

        $detalles = $comprobante->detalle ?? [];
        foreach ($detalles as $detalle) {
            $montoValor = $detalle->mtoValorVenta ?? 0;
            if (($detalle->tipAfeIgv ?? 0) == 21) {
                $montoValor = $detalle->mtoValorUnitario ?? 0;
            }
            $lines[] = ['left', strtoupper(str_pad($detalle->codProducto ?? 0, 5, '0', STR_PAD_LEFT) . ' ' . substr($detalle->descripcion ?? '', 0, 34))];

            $cantCajon = $detalle->ref_producto_cantidad_cajon ?? 1;
            $cantVendida = $detalle->ref_producto_cant_vendida ?? 0;
            $precioCajon = $detalle->ref_producto_precio_cajon ?? 0;
            $totalImpuesto = $detalle->totalImpuestos ?? 0;

            $lines[] = [
                'left',
                'CAJX' . str_pad($cantCajon, 2, '0', STR_PAD_LEFT) . '    '
                    . str_pad(number_format($cantVendida, $calcularDigitos($cantCajon), '.', ''), 6, ' ', STR_PAD_LEFT) . ' '
                    . str_pad(number_format($precioCajon, 2), 10, ' ', STR_PAD_LEFT) . ' '
                    . str_pad(number_format($montoValor + $totalImpuesto, 2), 12, ' ', STR_PAD_LEFT),
            ];
        }

        $lines[] = ['left', '**SON: ' . strtoupper($formatter->toInvoice($comprobante->mtoImpVenta ?? 0, 2, 'SOLES'))];
        $lines[] = ['left', '---------------------------------------'];
        $lines[] = ['left', 'NUMERO DE ITEMS = ' . count($detalles)];
        $lines[] = ['left', str_pad('IMPORTE BRUTO: ', 15, ' ', STR_PAD_RIGHT) . str_pad(number_format($comprobante->subTotal ?? 0, 2), 12, ' ', STR_PAD_LEFT)];
        $lines[] = ['left', str_pad('DESCUENTOS : ', 15, ' ', STR_PAD_RIGHT) . str_pad('0.00', 12, ' ', STR_PAD_LEFT)];

        if (($comprobante->tipoDoc ?? '') === '01') {
            $lines[] = ['left', str_pad('IMPORTE NETO : ', 15, ' ', STR_PAD_RIGHT) . str_pad(number_format($comprobante->valorVenta ?? 0, 2), 12, ' ', STR_PAD_LEFT)];
            $lines[] = ['left', str_pad('IMPORTE IGV : ', 15, ' ', STR_PAD_RIGHT) . str_pad(number_format($comprobante->totalImpuestos ?? 0, 2), 12, ' ', STR_PAD_LEFT)];
        }

        $lines[] = ['left', str_pad('IMPORTE TOTAL: ', 15, ' ', STR_PAD_RIGHT) . str_pad(number_format($comprobante->mtoImpVenta ?? 0, 2), 12, ' ', STR_PAD_LEFT)];
        $lines[] = ['left', ''];
        $lines[] = ['left', strtoupper('CHOFER: ' . str_pad($comprobante->conductor_id ?? 0, 3, '0', STR_PAD_LEFT) . ' ' . ($comprobante->conductor->name ?? ''))];
        $lines[] = ['left', ''];
        $lines[] = ['left', 'REPRESENTACION IMPRESA DE BOLETA ELECTRONICA'];
        $lines[] = ['left', 'AUTORIZADO MEDIANTE RESOLUCION'];
        $lines[] = ['left', 'NRO.:340-2017/SUNAT'];
        $lines[] = ['left', 'VB'];

        return $lines;
    }
}
