<?php defined('_ESPADA') or die(NO_ACCESS);

/* base */
require(__DIR__."/base/ILayout.php");

require(__DIR__."/base/Config.php");
require(__DIR__."/base/ErrorPage.php");
require(__DIR__."/base/Exception.php");
require(__DIR__."/base/Holders.php");
require(__DIR__."/base/Langs.php");
require(__DIR__."/base/LayoutViewer.php");
require(__DIR__.'/base/Modules.php');
require(__DIR__.'/base/Notice.php');
require(__DIR__."/base/PageAlias.php");
require(__DIR__."/base/SitePage.php");
require(__DIR__."/base/SitePages.php");

/* classes */
require(__DIR__.'/classes/Layout.php');
require(__DIR__.'/classes/Module.php');
require(__DIR__.'/classes/Site.php');

/* helpers */
require(__DIR__.'/helpers/Args.php');
require(__DIR__."/helpers/Fields.php");
require(__DIR__.'/helpers/File.php');
require(__DIR__.'/helpers/Package.php');
require(__DIR__."/helpers/Page.php");
require(__DIR__."/helpers/Pages.php");
require(__DIR__."/helpers/Path.php");
require(__DIR__."/helpers/Uri.php");


class Espada {
	static private Espada|null $Instance = null;
	static private bool $Initialized = false;
    /** @var list<string> */
	static private array $LoadedECoreClasses = [];

	static public function ChangePage(string $pageName): void {
		$page = \E\Pages::Get($pageName);
		if ($page === null)
			throw new \Exception("Page `{$pageName}` does not exist.");

		self::SetPage($page);
	}

	static public function Create(): void {
		if (self::$Instance !== null)
			throw new \Exception('Espada already created.');

		new Espada();
	}

    static public function Deinitialize(): void {
        if (self::$Instance === null)
            return;
        if (self::$Instance->site === null)
            return;

        self::$Instance->site->deinitialize();
        self::$Instance->site = null;
	}

	static public function Initialize(\E\Site $site): void {
        assert(self::$Instance !== null);

		if (PREINIT_CONTENTS !== '')
			E\Notice::Add(PREINIT_CONTENTS);

		if (self::$Instance->site !== null)
			throw new \Exception("Espada already initialized.");

		self::$Initialized = true;

		self::$Instance->site = $site;
		$site->initialize();
	}

    static public function IsInitialized(): bool {
        return self::$Initialized;
    }

    /** @phpstan-ignore method.unused */
	static private function LoadECoreClass(string $class): bool {
		if (in_array($class, self::$LoadedECoreClasses))
			return true;

		$class_array = explode('\\', $class);
		$class_array_length = count($class_array);

		// if ($class_array_length < 1)
		// 	return false;

		if ($class_array[0] !== 'EC')
			return false;

		$class_array = array_splice($class_array, 1);
		$class_array_length--;

		$add_alias = false;
		if ($class_array_length === 1) {
			$class_array = array(substr($class_array[0], 1), $class_array[0]);
			$class_array_length = 2;
			$add_alias = true;
		}

		$class_path = 'classes';
		for ($i = 1; $i < $class_array_length; $i++)
			$class_path .= '/' . $class_array[$i];
		$class_path .= '.php';

		$class_path = E\Package::Path($class_array[0], $class_path, true);

		if ($class_path === null)
			return false;

		require($class_path);
		self::$LoadedECoreClasses[] = $class;

		if ($add_alias) {
			$full_class_name = 'EC\\' . implode('\\', $class_array);
			class_alias($full_class_name, $class);
			self::$LoadedECoreClasses[] = $full_class_name;
		} else if ($class_array_length === 2){
			if ($class_array[0] === substr($class_array[1], 1)) {
				$short_class_name = 'EC\\' . $class_array[1];
				class_alias($class, $short_class_name);
				self::$LoadedECoreClasses[] = $short_class_name;
			}
		}

		return true;
	}

	// static private function LoadECoreClass($class) {
	// 	if (in_array($class, self::$LoadedClasses))
	// 		return true;
	//
	// 	$class_array = explode('_', $class);
	// 	$class_array_length = count($class_array);
	//
	// 	$add_alias = false;
	// 	if ($class_array_length === 1) {
	// 		$class_array = array(substr($class_array[0], 1), $class_array[0]);
	// 		$class_array_length = 2;
	// 		$add_alias = true;
	// 	}
	//
	// 	$class_path = 'classes/';
	// 	for ($i = 1; $i < $class_array_length - 1; $i++)
	// 		$class_path .= $class_array[$i] . '/';
	// 	$class_path .= implode('_', $class_array) . '.php';
	//
	// 	$class_path = \E\Package::Path($class_array[0], $class_path);
	//
	// 	if ($class_path === null) {
	// 		// throw new \Exception('Class `' . $class . '` does not exist.');
	// 		return false;
	// 	}
	//
	// 	require($class_path);
	// 	self::$LoadedClasses[] = $class;
	//
	// 	if ($add_alias)
	// 		class_alias(implode('_', $class_array), $class);
	//
	// 	return true;
	// }

	static public function NoAccess(string $message = ''): void {
		self::Deinitialize();

		header('HTTP/1.1 401 Unauthorized');
		echo $message;
		exit();
	}

    static public function Forbidden(string $message = ''): void {
		self::Deinitialize();

		header('HTTP/1.1 403 Forbidden');
		echo $message;
		exit();
	}

	static public function NotFound(string $message = ''): void {
		self::Deinitialize();

		header('HTTP/1.1 404 Not Found');
		echo $message;
		exit();
	}

	static public function Redirect(string $uri, int $httpResponseCode = 303): void {
		self::Deinitialize();

		header('Location: ' . $uri, TRUE, $httpResponseCode);
		exit();
	}

    static public function TooManyRequests(string $message = '', 
            int|null $retryAfter = null): void {
        self::Deinitialize();

        header('HTTP/1.1 429 Too Many Requests');
        if ($retryAfter !== null)
            header('Retry-After: ' . $retryAfter);
        echo $message;

		exit();
    }

	// static private function GetPageFilePath($page_path) {
	// 	$page_path_array = explode(':', $page_path);
	// 	if (count($page_path_array) !== 2)
	// 		throw new \Exception('Wrong page file path format:' . $page_path);

	// 	return \E\Package::Path($page_path_array[0],
	// 			'pages/' . $page_path_array[1] . '.php');
	// }

	static public function SetPage(\E\Page $page): void {
		if (self::$Instance !== null)
			self::Deinitialize();

		require($page->getFilePath());

        assert(self::$Instance !== null);

		self::$Instance->display();
		self::Deinitialize();

		exit;
	}


	// private $pagePath;
	private E\Site|null $site;

	private function __construct() {
        $this->site = null;

		self::$Instance = $this;

		set_exception_handler('\E\Exception::ExceptionHandler');
		set_error_handler(function(int $errno, string $errstr, string $errfile,
			    int $errline): bool {
            return E\Exception::ErrorHandler($errno, $errstr, $errfile, $errline);
        }, E_ALL);
				// E_ERROR | E_WARNING | E_NOTICE);

		spl_autoload_register('Espada::LoadECoreClass');

		if (!\E\File::Exists(PATH_CACHE))
			mkdir(PATH_CACHE, 0700, true);
		if (!\E\File::Exists(PATH_TMP))
			mkdir(PATH_TMP, 0700, true);
        
        /** @var string */
        $requestUri = $_SERVER['REQUEST_URI'];

		$eUri = new \E\Uri($requestUri);

		if ($eUri->getUri() !== urldecode($requestUri)) {
            header('Location: ' . $eUri->getUri(), TRUE, 303);
		    exit();
        }

        $e_langs = new \E\Langs();
		$e_pages = new \E\Pages($e_langs, $eUri);

		/* Page Path */
        $page = \E\Pages::Get();
        if ($page === null)
            throw new \Exception("No default page set.");

		self::SetPage($page);
	}

	public function display(): void {
        assert(self::$Instance !== null);

		if (self::$Instance->site === null)
			throw new \Exception('\E\Site has not been initialized.');

		// self::$Instance->site->initialize_Fields();

		self::$Instance->site->display();

		// $layout = self::$Instance->site->getRootL();
		// if ($layout === null)
		// 	throw new \Exception('Root layout not set.');
		//
		// $layout->display();
	}

	// public function getPagePath() {
	// 	return $this->pagePath;
	// }

	// private function requirePage($pagePath) {
	// 	require($pagePath);
	// }
}
