<?php
	require_once('Connection.php');

	class Sitemap extends Connection {
		
		private $items = [];
		
		public function __construct() {
			// Parent constructor will handle initialization
		}
		
		/**
		 * Add URL to sitemap
		 */
		public function addUrl($url, $priority = 0.5, $changefreq = 'monthly', $lastmod = null) {
			$this->items[] = [
				'loc' => $url,
				'priority' => $priority,
				'changefreq' => $changefreq,
				'lastmod' => $lastmod ? date('Y-m-d', $lastmod) : date('Y-m-d')
			];
		}
		
		/**
		 * Generate XML sitemap
		 */
		public function generate() {
			$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
			$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			
			$site_url = $this->site_url();
			
			foreach ($this->items as $item) {
				$url = $site_url . '/' . ltrim($item['loc'], '/');
				$xml .= "\t<url>\n";
				$xml .= "\t\t<loc>" . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</loc>\n";
				$xml .= "\t\t<lastmod>" . $item['lastmod'] . "</lastmod>\n";
				$xml .= "\t\t<changefreq>" . $item['changefreq'] . "</changefreq>\n";
				$xml .= "\t\t<priority>" . $item['priority'] . "</priority>\n";
				$xml .= "\t</url>\n";
			}
			
			$xml .= '</urlset>';
			return $xml;
		}
		
		/**
		 * Generate complete sitemap with all pages
		 */
		public function generateFullSitemap() {
			// Homepage
			$this->addUrl('', 1.0, 'daily');
			
			// Static pages
			$this->addUrl('about-us', 0.8, 'monthly');
			$this->addUrl('contact-us', 0.8, 'monthly');
			$this->addUrl('frequently-asked-questions', 0.8, 'monthly');
			$this->addUrl('privacy-policy', 0.7, 'yearly');
			$this->addUrl('terms-condition', 0.7, 'yearly');
			$this->addUrl('become-seller', 0.8, 'monthly');
			$this->addUrl('category-list', 0.9, 'weekly');
			$this->addUrl('business-list', 0.9, 'weekly');
			
			// Categories
			$categories_query = $this->sqlSelect('SELECT * FROM tbl_category WHERE status=1');
			if ($categories_query !== false) {
				while ($cat = $categories_query->fetch_assoc()) {
					$this->addUrl('category/' . $cat['slug'], 0.7, 'weekly');
				}
			}
			
			// Businesses
			$businesses_query = $this->sqlSelect('SELECT * FROM tbl_business WHERE status=1');
			if ($businesses_query !== false) {
				while ($biz = $businesses_query->fetch_assoc()) {
					$lastmod = !empty($biz['updated']) ? strtotime($biz['updated']) : (!empty($biz['created']) ? strtotime($biz['created']) : time());
					$this->addUrl('business/' . $biz['slug'], 0.6, 'weekly', $lastmod);
				}
			}
			
			// Products (only active products)
			$products_query = $this->sqlSelect('SELECT * FROM tbl_product WHERE status=1 ORDER BY updated DESC');
			if ($products_query !== false) {
				while ($product = $products_query->fetch_assoc()) {
					$lastmod = !empty($product['updated']) ? strtotime($product['updated']) : (!empty($product['created']) ? strtotime($product['created']) : time());
					$this->addUrl('product/' . $product['slug'], 0.5, 'weekly', $lastmod);
				}
			}
			
			return $this->generate();
		}
		
	/**
	 * Save sitemap to file
	 */
	public function saveToFile($filename = 'sitemap.xml') {
		try {
			$content = $this->generateFullSitemap();
			$file_path = dirname(dirname(__DIR__)) . '/' . $filename;
			
			// Check if directory is writable
			$dir = dirname($file_path);
			if (!is_writable($dir)) {
				error_log("Sitemap directory is not writable: " . $dir);
				return false;
			}
			
			$result = file_put_contents($file_path, $content);
			if ($result === false) {
				error_log("Failed to write sitemap file: " . $file_path);
				return false;
			}
			
			return true;
		} catch (Exception $e) {
			error_log("Sitemap save exception: " . $e->getMessage());
			return false;
		}
	}
	}
?>

