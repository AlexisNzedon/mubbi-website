<?php
	require_once('Setting.php');

	class SEO extends Setting {

		/**
		 * Generate meta tags HTML
		 */
		public function generateMetaTags($data = []) {
			$site_name = $this->site_name();
			$site_url = $this->site_url();
			
			// Default values
			$title = isset($data['title']) ? $data['title'] : $site_name . ' - Your Digital Marketplace - Sellers Meet Buyers';
			$description = isset($data['description']) ? $data['description'] : 'Your Digital Marketplace where sellers meet buyers';
			$keywords = isset($data['keywords']) ? $data['keywords'] : '';
			$image = isset($data['image']) ? $data['image'] : $this->generate_url('asset/img/Mubbi.jpg');
			$url = isset($data['url']) ? $data['url'] : $site_url;
			$type = isset($data['type']) ? $data['type'] : 'website';
			$noindex = isset($data['noindex']) ? $data['noindex'] : false;
			$canonical = isset($data['canonical']) ? $data['canonical'] : $url;
			
			// Ensure image is absolute URL
			if (!empty($image) && strpos($image, 'http') !== 0) {
				$image = $this->generate_url($image);
			}
			
			// Ensure canonical is absolute URL
			if (!empty($canonical) && strpos($canonical, 'http') !== 0) {
				$canonical = $this->generate_url($canonical);
			}

			$html = '';
			
			// Title
			$html .= '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>' . "\n";
			
			// Basic meta tags
			$html .= '<meta name="description" content="' . htmlspecialchars($this->truncateString($description, 160), ENT_QUOTES, 'UTF-8') . '">' . "\n";
			if (!empty($keywords)) {
				$html .= '<meta name="keywords" content="' . htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			}
			
			// Robots meta
			if ($noindex) {
				$html .= '<meta name="robots" content="noindex, nofollow">' . "\n";
			} else {
				$html .= '<meta name="robots" content="index, follow">' . "\n";
			}
			
			// Canonical URL
			$html .= '<link rel="canonical" href="' . htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			
			// Open Graph tags
			$html .= $this->generateOpenGraphTags($title, $description, $image, $url, $type, $site_name);
			
			// Twitter Card tags
			$html .= $this->generateTwitterCardTags($title, $description, $image);
			
			return $html;
		}

		/**
		 * Generate Open Graph meta tags
		 */
		private function generateOpenGraphTags($title, $description, $image, $url, $type, $site_name) {
			$html = '';
			$html .= '<meta property="og:type" content="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta property="og:description" content="' . htmlspecialchars($this->truncateString($description, 200), ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta property="og:image" content="' . htmlspecialchars($image, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta property="og:url" content="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta property="og:site_name" content="' . htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta property="og:locale" content="en_US">' . "\n";
			
			return $html;
		}

		/**
		 * Generate Twitter Card meta tags
		 */
		private function generateTwitterCardTags($title, $description, $image) {
			$html = '';
			$html .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
			$html .= '<meta name="twitter:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta name="twitter:description" content="' . htmlspecialchars($this->truncateString($description, 200), ENT_QUOTES, 'UTF-8') . '">' . "\n";
			$html .= '<meta name="twitter:image" content="' . htmlspecialchars($image, ENT_QUOTES, 'UTF-8') . '">' . "\n";
			
			return $html;
		}

		/**
		 * Generate Structured Data (JSON-LD)
		 */
		public function generateStructuredData($data) {
			if (empty($data['structured_data'])) {
				return '';
			}
			
			$structured_data = $data['structured_data'];
			$html = '';
			
			// If it's an array of structured data items
			if (is_array($structured_data) && isset($structured_data[0]) && is_array($structured_data[0])) {
				foreach ($structured_data as $item) {
					if (!empty($item)) {
						$json = json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
						$html .= '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>' . "\n";
					}
				}
			} else {
				// Single structured data object
				$json = json_encode($structured_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
				$html .= '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>' . "\n";
			}
			
			return $html;
		}

		/**
		 * Generate Product Structured Data
		 */
		public function generateProductStructuredData($product, $category = null, $business = null, $reviews = null) {
			$site_url = $this->site_url();
			$product_url = $this->generate_url('product/' . $product['slug']);
			$product_image = !empty($product['img']) ? $this->generate_url('asset/img/product/' . $product['img']) : $this->generate_url('asset/img/Mubbi.jpg');
			
			if (strpos($product_image, 'http') !== 0) {
				$product_image = $this->generate_url($product_image);
			}
			
			$structured_data = [
				'@context' => 'https://schema.org',
				'@type' => 'Product',
				'name' => $product['name'],
				'description' => !empty($product['description']) ? $this->truncateString(strip_tags($product['description']), 500) : $product['name'],
				'image' => $product_image,
				'sku' => $product['product'] ?? '',
				'url' => $product_url,
				'offers' => [
					'@type' => 'Offer',
					'price' => $product['price'] ?? 0,
					'priceCurrency' => 'NGN',
					'availability' => ($product['quantity'] ?? 0) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
					'url' => $product_url,
					'seller' => [
						'@type' => 'Organization',
						'name' => $business['name'] ?? 'Mubbi Seller'
					]
				]
			];
			
			// Add category if available
			if ($category && !empty($category['name'])) {
				$structured_data['category'] = $category['name'];
			}
			
			// Add brand if business is available
			if ($business && !empty($business['name'])) {
				$structured_data['brand'] = [
					'@type' => 'Brand',
					'name' => $business['name']
				];
			}
			
			// Add aggregate rating if reviews are available
			if ($reviews && is_array($reviews) && count($reviews) > 0) {
				$total_rating = 0;
				$review_count = count($reviews);
				foreach ($reviews as $review) {
					$total_rating += floatval($review['rating'] ?? 0);
				}
				$average_rating = $review_count > 0 ? round($total_rating / $review_count, 1) : 0;
				
				if ($average_rating > 0) {
					$structured_data['aggregateRating'] = [
						'@type' => 'AggregateRating',
						'ratingValue' => $average_rating,
						'reviewCount' => $review_count,
						'bestRating' => 5,
						'worstRating' => 1
					];
				}
			}
			
			return $structured_data;
		}

		/**
		 * Generate Organization Structured Data
		 */
		public function generateOrganizationStructuredData($data = []) {
			$site_url = $this->site_url();
			$site_name = $this->site_name();
			$logo = $this->generate_url('asset/img/logo.png');
			
			$structured_data = [
				'@context' => 'https://schema.org',
				'@type' => 'Organization',
				'name' => $site_name,
				'url' => $site_url,
				'logo' => $logo,
				'sameAs' => isset($data['social_links']) ? $data['social_links'] : []
			];
			
			if (isset($data['description'])) {
				$structured_data['description'] = $data['description'];
			}
			
			if (isset($data['contact_email'])) {
				$structured_data['contactPoint'] = [
					'@type' => 'ContactPoint',
					'email' => $data['contact_email'],
					'contactType' => 'customer service'
				];
			}
			
			return $structured_data;
		}

		/**
		 * Generate LocalBusiness Structured Data
		 */
		public function generateLocalBusinessStructuredData($business, $shops = []) {
			$site_url = $this->site_url();
			$business_url = $this->generate_url('business/' . $business['slug']);
			
			$structured_data = [
				'@context' => 'https://schema.org',
				'@type' => 'LocalBusiness',
				'name' => $business['name'],
				'description' => !empty($business['description']) ? $this->truncateString(strip_tags($business['description']), 500) : $business['name'],
				'url' => $business_url
			];
			
			if (!empty($business['email'])) {
				$structured_data['email'] = $business['email'];
			}
			
			if (!empty($business['phone'])) {
				$structured_data['telephone'] = $business['phone'];
			}
			
			// Add address if shops are available
			if (!empty($shops) && is_array($shops)) {
				$shop = $shops[0]; // Use first shop for address
				$address_parts = [];
				if (!empty($shop['address'])) $address_parts[] = $shop['address'];
				if (!empty($shop['town'])) $address_parts[] = $shop['town'];
				if (!empty($shop['lga'])) $address_parts[] = $shop['lga'];
				if (!empty($shop['state'])) $address_parts[] = $shop['state'];
				
				if (!empty($address_parts)) {
					$structured_data['address'] = [
						'@type' => 'PostalAddress',
						'streetAddress' => $shop['address'] ?? '',
						'addressLocality' => $shop['town'] ?? '',
						'addressRegion' => $shop['state'] ?? '',
						'addressCountry' => 'NG'
					];
				}
			}
			
			return $structured_data;
		}

		/**
		 * Generate Website Structured Data with SearchAction
		 */
		public function generateWebsiteStructuredData() {
			$site_url = $this->site_url();
			$site_name = $this->site_name();
			
			return [
				'@context' => 'https://schema.org',
				'@type' => 'WebSite',
				'name' => $site_name,
				'url' => $site_url,
				'potentialAction' => [
					'@type' => 'SearchAction',
					'target' => [
						'@type' => 'EntryPoint',
						'urlTemplate' => $site_url . '/search/{search_term_string}'
					],
					'query-input' => 'required name=search_term_string'
				]
			];
		}

		/**
		 * Generate BreadcrumbList Structured Data
		 */
		public function generateBreadcrumbStructuredData($items) {
			if (empty($items) || !is_array($items)) {
				return null;
			}
			
			$site_url = $this->site_url();
			$breadcrumb_items = [];
			
			foreach ($items as $index => $item) {
				$position = $index + 1;
				$breadcrumb_items[] = [
					'@type' => 'ListItem',
					'position' => $position,
					'name' => $item['name'],
					'item' => isset($item['url']) ? (strpos($item['url'], 'http') === 0 ? $item['url'] : $this->generate_url($item['url'])) : $site_url
				];
			}
			
			return [
				'@context' => 'https://schema.org',
				'@type' => 'BreadcrumbList',
				'itemListElement' => $breadcrumb_items
			];
		}

		/**
		 * Generate CollectionPage Structured Data for Categories
		 */
		public function generateCollectionPageStructuredData($category, $product_count = 0) {
			$site_url = $this->site_url();
			$category_url = $this->generate_url('category/' . $category['slug']);
			
			return [
				'@context' => 'https://schema.org',
				'@type' => 'CollectionPage',
				'name' => $category['name'],
				'description' => !empty($category['description']) ? $category['description'] : 'Shop ' . $category['name'] . ' on Mubbi',
				'url' => $category_url,
				'mainEntity' => [
					'@type' => 'ItemList',
					'numberOfItems' => $product_count
				]
			];
		}

		/**
		 * Truncate string to specified length
		 */
		private function truncateString($string, $length = 160) {
			if (strlen($string) <= $length) {
				return $string;
			}
			return substr($string, 0, $length - 3) . '...';
		}
	}
?>

