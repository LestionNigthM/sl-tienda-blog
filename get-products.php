<?php
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
set_time_limit(180);

// Cabeceras de seguridad (este endpoint no carga config.php)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer-when-downgrade');
}

$STORE_ID = '252016';

// ============================================================
// FileCache mínimo (embebido — no requiere la del blog)
// ============================================================
class FileCache
{
    public function __construct(private string $dir = __DIR__ . '/cache/', private int $ttl = 21600)
    {
        if (!is_dir($this->dir)) mkdir($this->dir, 0755, true);
    }
    public function get(string $key): mixed
    {
        $file = $this->dir . md5($key) . '.cache';
        if (!file_exists($file)) return null;
        if (time() - filemtime($file) > $this->ttl) return null;
        $data = json_decode((string)file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
    // Devuelve el caché aunque esté vencido (para servirlo si el scrapeo falla)
    public function getStale(string $key): mixed
    {
        $file = $this->dir . md5($key) . '.cache';
        if (!file_exists($file)) return null;
        $data = json_decode((string)file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
    public function set(string $key, mixed $data): void
    {
        file_put_contents($this->dir . md5($key) . '.cache', json_encode($data), LOCK_EX);
    }
}

// ============================================================
// Cliente SL Marketplace (idéntico al del blog, autocontenido)
// ============================================================
class SLMarketplaceClient
{
    private const BASE = 'https://marketplace.secondlife.com';
    private ?array $preciosManuales = null;

    // Precios manuales: se cargan una sola vez por petición
    private function preciosManuales(): array
    {
        if ($this->preciosManuales === null) {
            $path = __DIR__ . '/precios.json';
            $this->preciosManuales = is_file($path)
                ? (json_decode((string)file_get_contents($path), true) ?? [])
                : [];
        }
        return $this->preciosManuales;
    }

    // Familias de cuerpo para el filtro, en el orden en que se muestran
    public const BODY_FAMILIES = ['Maitreya', 'LaraX', 'Legacy', 'Reborn', 'Kupra', 'Waifu', 'NHumana'];

    // Datos verificados de cuerpos (cuerpos.json): mandan sobre el scraper
    private ?array $cuerpos = null;
    private ?string $cuerposHash = null;

    private function cuerpos(): array
    {
        if ($this->cuerpos === null) {
            $path = __DIR__ . '/cuerpos.json';
            $raw = is_file($path) ? (string)file_get_contents($path) : '';
            $this->cuerposHash = md5($raw);
            $decoded = json_decode($raw, true);
            $this->cuerpos = is_array($decoded) ? $decoded : [];
        }
        return $this->cuerpos;
    }

    // Hash del contenido de cuerpos.json: si Javier lo edita, el caché
    // de productos se invalida solo (si no, tardaría 6 horas en notarse).
    private function cuerposHash(): string
    {
        $this->cuerpos();
        return $this->cuerposHash ?? '';
    }

    // Detecta familias de cuerpo en un texto (título, slug o descripción),
    // sin inventar nada: solo lo que el texto menciona.
    // 'Perky' es variante de Legacy y 'Lara' es el cuerpo Maitreya Lara;
    // 'Petite' es variante (Maitreya Petite o LaraX Petite) y no crea
    // familia por sí sola.
    public static function detectarCuerpos(string $text): array
    {
        $has = static function (string $word) use ($text): bool {
            return preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $text) === 1;
        };
        $found = [];
        if ($has('larax')) $found[] = 'LaraX';
        if ($has('maitreya') || $has('lara')) $found[] = 'Maitreya';
        if ($has('legacy') || $has('perky')) $found[] = 'Legacy';
        if ($has('reborn') || $has('ebody')) $found[] = 'Reborn';
        if ($has('kupra')) $found[] = 'Kupra';
        if ($has('waifu')) $found[] = 'Waifu';
        if ($has('nhumana')) $found[] = 'NHumana';
        $order = array_flip(self::BODY_FAMILIES);
        usort($found, static fn($a, $b) => $order[$a] <=> $order[$b]);
        return array_values(array_unique($found));
    }

    // Aplica cuerpos.json: si el archivo dice algo de un producto, manda el archivo.
    private function aplicarCuerpos(array $products): array
    {
        $cuerpos = $this->cuerpos();
        foreach ($products as $i => $p) {
            $id = (string)($p['id'] ?? '');
            if ($id === '' || !isset($cuerpos[$id]) || !is_array($cuerpos[$id])) continue;
            $entry = $cuerpos[$id];
            if (!empty($entry['universal'])) {
                $products[$i]['bodies'] = [];
                $products[$i]['universal'] = true;
            } elseif (isset($entry['bodies']) && is_array($entry['bodies'])) {
                $products[$i]['bodies'] = array_values(array_intersect(self::BODY_FAMILIES, $entry['bodies']));
                $products[$i]['universal'] = false;
            }
        }
        return $products;
    }

    public function __construct(
        private string $storeId,
        private FileCache $cache,
        private int $cacheTtl = 21600
    ) {}

    public function getProducts(int $limit = 48, int $maxPages = 1, bool $withPrices = false): array
    {
        $cacheKey = "sl_products_store_{$this->storeId}_" . $this->cuerposHash();
        $cached = $this->cache->get($cacheKey);
        if (is_array($cached)) return array_slice($cached, 0, $limit);

        $products = [];
        for ($page = 1; $page <= $maxPages; $page++) {
            $html = $this->fetchStorePage($page);
            if ($html === null) break;
            $pageProducts = $this->extractProducts($html);
            if (empty($pageProducts)) break;
            $products = array_merge($products, $pageProducts);
            if (count($products) >= $limit) break;
        }

        // Deduplicar por URL
        $products = array_values(array_column($products, null, 'url'));

        if ($products) {
            if ($withPrices) {
                $products = $this->enrichWithDetails($products);
            }
            // cuerpos.json manda sobre lo extraído por el scraper
            $products = $this->aplicarCuerpos($products);
            $this->cache->set($cacheKey, $products);
        } else {
            // Si el scrapeo falló, servir el caché anterior aunque esté vencido
            $stale = $this->cache->getStale($cacheKey);
            if (is_array($stale)) return array_slice($stale, 0, $limit);
        }

        return array_slice($products, 0, $limit);
    }

    private function fetchStorePage(int $page): ?string
    {
        $params = http_build_query([
            'search[page]'           => $page,
            'search[per_page]'       => 48,
            'search[sort]'           => 'released_at_desc',
            'search[store_id]'       => $this->storeId,
            'search[maturity_level]' => 'G',
        ]);
        return $this->httpGet(self::BASE . "/stores/{$this->storeId}?{$params}");
    }

    private function extractProducts(string $html): array
    {
        $products = [];

        if (!preg_match_all(
            '#<a[^>]+href="(/s/[A-Za-z0-9-]+/\d+)"[^>]*>(.*?)</a>#is',
            $html, $matches, PREG_SET_ORDER
        )) {
            return [];
        }

        $seen = [];
        foreach ($matches as $m) {
            $path  = $m[1];
            $inner = trim(strip_tags($m[2]));

            // Título: texto del enlace, o derivado del slug
            $title = $inner;
            if ($title === '' || mb_strlen($title) < 3) {
                if (preg_match('#/s/([^/]+)/\d+#', $path, $s)) {
                    $title = str_replace('-', ' ', $s[1]);
                } else {
                    continue;
                }
            }

            // Imagen dentro del enlace o contexto cercano
            $image = '';
            if (preg_match('#<img[^>]+src="([^"]+)"#i', $m[0], $img)) {
                $image = html_entity_decode($img[1]);
            }
            if ($image === '') {
                $pos = strpos($html, $path);
                if ($pos !== false) {
                    $context = substr($html, max(0, $pos - 500), 1500);
                    if (preg_match('#https://slm-assets[^"\'\s]+#i', $context, $im)) {
                        $image = $im[0];
                    }
                }
            }

            if (isset($seen[$path])) {
                if ($image !== '' && $seen[$path]['image'] === '') {
                    $seen[$path]['image'] = $image;
                }
                continue;
            }

            // Intentar extraer el precio del contexto HTML de la tienda
            $price = null;
            $pos = strpos($html, $path);
            if ($pos !== false) {
                $context = substr($html, max(0, $pos - 200), 800);
                if (preg_match('/L\$\s*([\d,.]+)/i', strip_tags($context), $pm)) {
                    $price = 'L$ ' . $pm[1];
                }
            }

            // Extraer el ID numérico de forma infalible buscando cualquier secuencia de números al final de la ruta
$productId = '';
if (preg_match('/\/(\d+)(?:\/?|\?.*)$/', $path, $m)) {
    $productId = $m[1];
} elseif (preg_match('/\/(\d+)$/', $path, $m2)) {
    $productId = $m2[1];
}

            // Asignar precio: 1. Del JSON manual, 2. Si no, L$ ---
            $price = $this->preciosManuales()[$productId] ?? 'L$ ---';

            $seen[$path] = [
                'id'        => $productId,
                'title'     => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
                'url'       => self::BASE . $path,
                'image'     => $image,
                'price'     => $price,
                // Cuerpos mencionados en el título o en el slug. El scraper
                // no inventa nada: cuerpos.json puede corregirlos después.
                'bodies'    => self::detectarCuerpos($title . ' ' . $path),
                'universal' => false,
            ];
        }

        return array_values($seen);
    }

    public function getProductDetail(string $productUrl): ?array
    {
        $cacheKey = 'sl_product_v2_' . md5($productUrl);
        $cached = $this->cache->get($cacheKey);
        if (is_array($cached)) return $cached;

        // La ficha de detalle se pide en su forma /p/ (la /s/ redirige y
        // desde algunos servidores no responde bien).
        $detailUrl = preg_replace('#/s/([^/]+)/(\d+)#', '/p/$1/$2', $productUrl) ?? $productUrl;
        $html = $this->httpGet($detailUrl);
        if ($html === null) return null;

        // El Marketplace a veces devuelve a los robots la ficha de OTRO
        // producto: solo confiamos en la página si su <title> o su <h1>
        // menciona este producto. Si no, no usamos nada de ella (ni el
        // precio, que sería el del otro producto).
        if (!$this->paginaEsDelProducto($html, $productUrl)) return null;

        // og:title para título bonito
        $title = null;
        if (preg_match('/property=["\']og:title["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $m)) {
            $title = html_entity_decode($m[1]);
        }

        $price = null;
        if (preg_match('/itemprop=["\']price["\'][^>]*content=["\']([\d.,]+)["\']/i', $html, $m)) {
            $price = 'L$ ' . $m[1];
        } elseif (preg_match('/L\$\s*([\d.,]+)/i', strip_tags($html), $m)) {
            $price = 'L$ ' . $m[1];
        }

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $result = ['price' => $price, 'title' => $title, 'bodies' => self::detectarCuerpos($text)];
        $this->cache->set($cacheKey, $result);
        return $result;
    }

    // ¿La página descargada es de verdad este producto? El <title> o el
    // primer <h1> debe contener las primeras palabras del slug.
    private function paginaEsDelProducto(string $html, string $productUrl): bool
    {
        if (!preg_match('#/([A-Za-z0-9-]+)/\d+#', $productUrl, $sm)) return false;
        $tokens = preg_split('/-+/', $sm[1], -1, PREG_SPLIT_NO_EMPTY);
        $token = implode(' ', array_slice($tokens ?: [], 0, 2));
        if ($token === '') return false;

        $haystack = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $haystack .= ' ' . html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
        }
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $m)) {
            $haystack .= ' ' . html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
        }
        return mb_stripos($haystack, $token) !== false;
    }

    // Trae la ficha de detalle de cada producto: corrige el precio y
    // extrae los cuerpos de la descripción. Si la ficha no carga (o no
    // es la del producto), se queda lo del listado y lo de cuerpos.json.
    private function enrichWithDetails(array $products): array
    {
        foreach ($products as $i => $product) {
            $detail = $this->getProductDetail($product['url']);
            if ($detail !== null) {
                if (!empty($detail['price'])) {
                    $products[$i]['price'] = $detail['price'];
                }
                if (!empty($detail['bodies'])) {
                    $products[$i]['bodies'] = $detail['bodies'];
                }
            }
            usleep(300000);
        }
        return $products;
    }

    private function httpGet(string $url): ?string
    {
        foreach ([0, 1] as $attempt) {
            $result = $this->doGet($url);
            if ($result !== null) return $result;
            if ($attempt === 0) usleep(500000);
        }
        return null;
    }

    private function doGet(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => [
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                    'Accept-Language: en-US,en;q=0.9',
                ],
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($body !== false && ($code === 200 || $code === 0)) ? (string)$body : null;
        }

        $ctx = stream_context_create(['http' => [
            'method'          => 'GET',
            'timeout'         => 20,
            'header'          => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\r\n"
                               . "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8\r\n"
                               . "Accept-Language: en-US,en;q=0.9\r\n",
            'follow_location' => 1,
            'max_redirects'   => 5,
        ]]);

        $body = @file_get_contents($url, false, $ctx);
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m) && (int)$m[1] >= 400) {
                return null;
            }
        }
        return is_string($body) ? $body : null;
    }
}

// ============================================================
// MODIFICACIÓN EN GET-PRODUCTS.PHP: Agrupar y clasificar
// ============================================================
// ============================================================
// EJECUCIÓN LIMPIA Y DIRECTA
// ============================================================
header('Content-Type: application/json; charset=utf-8');

$STORE_ID = '252016';

try {
    // Creamos la caché y el cliente aquí mismo, sin depender de nada previo
    $cacheClient = new FileCache();
    $slClient    = new SLMarketplaceClient($STORE_ID, $cacheClient);
    
    // Obtenemos los productos
    $products = $slClient->getProducts(limit: 48, maxPages: 1, withPrices: true);

    // Clasificador por categorías
    function detectarCategoria(string $title): string {
        $t = mb_strtolower($title, 'UTF-8');
        if (str_contains($t, 'dress') || str_contains($t, 'shirt') || str_contains($t, 'pants') || str_contains($t, 'skirt') || str_contains($t, 'outfit') || str_contains($t, 'ropa') || str_contains($t, 'set')) return 'Ropa';
        if (str_contains($t, 'hair') || str_contains($t, 'cabello') || str_contains($t, 'peluca')) return 'Cabello';
        if (str_contains($t, 'pose') || str_contains($t, 'animation') || str_contains($t, 'anim')) return 'Poses';
        if (str_contains($t, 'skin') || str_contains($t, 'body') || str_contains($t, 'head') || str_contains($t, 'piel') || str_contains($t, 'cabeza')) return 'Cuerpo/Piel';
        if (str_contains($t, 'decor') || str_contains($t, 'furniture') || str_contains($t, 'home') || str_contains($t, 'mueble')) return 'Hogar/Decoración';
        if (str_contains($t, 'hud') || str_contains($t, 'script') || str_contains($t, 'tool')) return 'Herramientas';
        return 'Accesorios';
    }

    $allCats = [];
    foreach ($products as &$p) {
        $cat = detectarCategoria($p['title']);
        $p['categories'] = [$cat];
        $allCats[$cat] = true;
    }
    unset($p);

    $payload = [
        'items'      => $products,
        'categories' => array_keys($allCats)
    ];

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('get-products.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudieron cargar los productos. Inténtalo más tarde.', 'items' => []]);
}
exit;