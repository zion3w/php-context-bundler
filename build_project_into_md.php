<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit('Access denied.');
}

// ================================================================
//  RUN: php gemini_doc_builder.php
//  Works on PHP 7.4+, Windows 10 / Linux / macOS
// ================================================================
//  CONFIGURATION — adjust here before running
// ================================================================

$builder = new GeminiDocBuilder();

$builder->init([
    'src' => __DIR__ . '/src',          // project source directory
    'out' => __DIR__ . '/project.md',   // output MD file
]);

// --- File inclusion masks -----------------------------------------
// Supported: *.php  |  *-config.json  |  app/*.php  |  *.{php,json}
$builder->setFileMasks([
	'*.php',
	'.htaccess',
    // 'build/*.css',
    // 'build/*.js',
    // '*-some.json',
    // 'routes/*.php',
]);

// --- Exclusion patterns -------------------------------------------
// Masks are checked against both the full relative path and the file/folder name
$builder->setExcludePatterns([
	'build_project_into_md.php',
	'.git/*',
	'node_modules/*',
	'*.lock',
    // '*lock.json',
    // 'storage/framework/*',
    // 'storage/logs/*',
    // 'bootstrap/cache/*',
    // 'database/migrations/*',
    // '* Copy.*',
    // 'img/*',
    // '*/vendor/*',
    // 'logs/*',
    // 'downloads/*',
    // 'OneSignal*',
    // '*/topics/*',
    // '*articles/content*',
    // 'tests/*',
    // '*-de.php',
    // '*/es.php',
    // '*lang*.php',
]);

// Global replacements for all files:
$builder->addGlobalHandlers([
	'/{TOKEN}/i' => '[HIDDEN]',
	'/{PASSWORD}/i' => '[HIDDEN]',
	'/\'token\'\s*=>\s*\'[^\']*\'/' => "'token' => '[HIDDEN]'",
	'/\'password\'\s*=>\s*\'[^\']*\'/' => "'password' => '[HIDDEN]'",
]);

// Replacements by path masks:
$builder->addPathHandlers([
	'config.php' => [
		'/\'gsearch_id\'\s*=>\s*\'[^\']*\'/' => "'gsearch_id' => '[HIDDEN]'",
		'/\'ga_id\'\s*=>\s*\'[^\']*\'/' => "'ga_id' => '[HIDDEN]'",
		'/\'fb_app_id\'\s*=>\s*\'[^\']*\'/' => "'fb_app_id' => '[HIDDEN]'",
        //
		'/\'user\'\s*=>\s*\'[^\']*\'/' => "'user' => '[HIDDEN]'",
		'/\'db_name\'\s*=>\s*\'[^\']*\'/' => "'db_name' => '[HIDDEN]'",
	],
    // 'config/database*' => [
    //      '/\'password\'\s*=>\s*\'[^\']*\'/' => "'password' => '[HIDDEN]'",
    //      '/\'username\'\s*=>\s*\'[^\']*\'/' => "'username' => '[HIDDEN]'",
    // ],
    // '*.env' => [
    //      '/DB_PASSWORD=.+/i' => 'DB_PASSWORD=[HIDDEN]',
    // ],
]);

// --- Global replacements (applied to ALL files) ------------------
// Syntax: addGlobalHandler(regex-pattern, replacement)
//
// $builder->addGlobalHandler('/\'secret\'\s*=>\s*\'[^\']*\'/', "'secret' => '[HIDDEN]'");
// $builder->addGlobalHandler('/APP_KEY=base64:[^\s\n]+/', 'APP_KEY=[HIDDEN]');

// --- Replacements for specific files/paths -----------------------
// Syntax: addPathHandler(path-mask, regex-pattern, replacement)
// Path mask — same format as in setExcludePatterns
//
// $builder->addPathHandler('config/database*', '/\'password\'\s*=>\s*\'[^\']*\'/', "'password' => '[HIDDEN]'");
// $builder->addPathHandler('*.env',            '/DB_PASSWORD=.+/',                   'DB_PASSWORD=[HIDDEN]');
// $builder->addPathHandler('config/mail*',     '/\'username\'\s*=>\s*\'[^\']*\'/',  "'username' => '[HIDDEN]'");

// ================================================================
//  EXECUTION
// ================================================================

$builder->build();

// ================================================================
//  CLASS (PHP 7.4)
// ================================================================

class GeminiDocBuilder
{
	private string $sourceDir  = '';
	private string $outputFile = '';

	/** @var string[] File inclusion masks */
	private array $fileMasks = ['*.php'];

	/** @var string[] Path/file exclusion masks */
	private array $excludePatterns = [];

	/** @var array<string, string> regex => replacement, for all files */
	private array $globalHandlers = [];

    /**
     * @var array<string, array<int, array{0:string,1:string}>>
     * pathMask => [[regex, replacement], ...]
     */
    private array $pathHandlers = [];

    // Highlighting language by extension for ```lang blocks in MD
    private array $highlightMap = [
    	'php'  => 'php',
    	'json' => 'json',
    	'js'   => 'javascript',
    	'ts'   => 'typescript',
    	'css'  => 'css',
    	'html' => 'html',
    	'xml'  => 'xml',
    	'yaml' => 'yaml',
    	'yml'  => 'yaml',
    	'env'  => 'bash',
    	'sh'   => 'bash',
    	'sql'  => 'sql',
    ];
    private array $highlightMapByName = [
    	'.htaccess'  => 'apache',
    	'.htpasswd'  => 'apache',
    	'dockerfile' => 'dockerfile',
    	'makefile'   => 'makefile',
    ];

    // ----------------------------------------------------------------

    public function init(array $config): self
    {
    	if (isset($config['src'])) {
    		$this->sourceDir = rtrim(str_replace('\\', '/', (string)$config['src']), '/');
    	}
    	if (isset($config['out'])) {
    		$this->outputFile = str_replace('\\', '/', (string)$config['out']);
    	}
    	return $this;
    }

    public function setFileMasks(array $masks): self
    {
    	$this->fileMasks = array_values($masks);
    	return $this;
    }

    public function setExcludePatterns(array $patterns): self
    {
    	$this->excludePatterns = array_values($patterns);
    	return $this;
    }

    /** Global replacement for all processed files */
    public function addGlobalHandler(string $regexPattern, string $replacement): self
    {
    	$this->globalHandlers[$regexPattern] = $replacement;
    	return $this;
    }

    /**
     * Replacement only for files whose relative path matches $pathMask.
     * Mask example: 'config/database*', '*.env', 'app/Http/Controllers/*'
     */
    public function addPathHandler(string $pathMask, string $regexPattern, string $replacement): self
    {
    	$this->pathHandlers[$pathMask][] = [$regexPattern, $replacement];
    	return $this;
    }

    // ----------------------------------------------------------------

    public function build(): void
    {
    	$this->guardInit();

    	$realSource = realpath($this->sourceDir);
    	if ($realSource === false || !is_dir($realSource)) {
    		$this->abort("Source directory not found: {$this->sourceDir}");
    	}

    	$realSource = str_replace('\\', '/', $realSource);

    	echo "\n";
    	echo "Source : {$realSource}\n";
    	echo "Output : {$this->outputFile}\n";
    	echo str_repeat('─', 60) . "\n";

    	$files = $this->collectFiles($realSource);

    	if (empty($files)) {
    		echo "WARNING: No matching files found.\n";
    		return;
    	}

    	$lines   = [];
    	$lines[] = "# Project Source Code";
    	$lines[] = "> Generated: " . date('Y-m-d H:i:s') . " | Files: " . count($files);
    	$lines[] = "";

    	foreach ($files as $relativePath => $absolutePath) {
    		echo "  + {$relativePath}\n";

    		$content = $this->processFile($absolutePath, $relativePath);

    		if ($content === '') {
                continue; // Skip empty file after cleaning
            }

            $lang    = $this->getLang($relativePath);
            $lines[] = "## `{$relativePath}`";
            $lines[] = "```{$lang}";
            $lines[] = $content;
            $lines[] = "```";
            $lines[] = "";
        }

        // Create output directory if needed
        $outDir = dirname($this->outputFile);
        if ($outDir !== '' && $outDir !== '.' && !is_dir($outDir)) {
        	mkdir($outDir, 0755, true);
        }

        $result = implode("\n", $lines);

        if (file_put_contents($this->outputFile, $result) === false) {
        	$this->abort("Cannot write to: {$this->outputFile}");
        }

        $kb = round(filesize($this->outputFile) / 1024, 1);
        echo str_repeat('─', 60) . "\n";
        echo "SUCCESS: {$this->outputFile} ({$kb} KB, " . count($files) . " files)\n\n";
    }

    // ----------------------------------------------------------------

    /**
     * Collects file list: relativePath => absolutePath
     */
    private function collectFiles(string $sourceDir): array
    {
    	$result = [];

    	$dir      = new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS);
    	$iterator = new RecursiveIteratorIterator($dir, RecursiveIteratorIterator::LEAVES_ONLY);

    	/** @var SplFileInfo $file */
    	foreach ($iterator as $file) {
    		if ($file->isDir()) {
    			continue;
    		}

    		$absolutePath = str_replace('\\', '/', $file->getPathname());
    		$relativePath = ltrim(str_replace($sourceDir, '', $absolutePath), '/');

    		if ($this->isExcluded($relativePath)) {
    			continue;
    		}

    		if (!$this->matchesFileMask($relativePath)) {
    			continue;
    		}

    		$result[$relativePath] = $absolutePath;
    	}

    	ksort($result);
    	return $result;
    }

    /**
     * Checks if the file matches at least one inclusion mask.
     * Mask without '/' is checked against the file name (basename).
     * Mask with '/' is checked against the full relative path.
     */
    private function matchesFileMask(string $relativePath): bool
    {
    	$basename = basename($relativePath);

    	foreach ($this->fileMasks as $mask) {
    		$mask = str_replace('\\', '/', $mask);

            // Mask contains path → check full relative path
    		if (strpos($mask, '/') !== false) {
    			if ($this->matchPattern($mask, $relativePath)) {
    				return true;
    			}
    			continue;
    		}

            // Simple mask (*.php) → check only file name
    		if ($this->matchPattern($mask, $basename)) {
    			return true;
    		}
    	}

    	return false;
    }

    /**
     * Checks if the path matches exclusion patterns.
     * Patterns like 'vendor/*' are checked as a path prefix.
     * Patterns without '/' are checked against each path segment.
     */
    private function isExcluded(string $relativePath): bool
    {
    	$relativePath = str_replace('\\', '/', $relativePath);
    	$segments     = explode('/', $relativePath);

    	foreach ($this->excludePatterns as $pattern) {
    		$pattern = str_replace('\\', '/', $pattern);

            // Full path check
    		if ($this->matchPattern($pattern, $relativePath)) {
    			return true;
    		}

            // For patterns without '/' — check each path segment
            // This allows excluding hidden folders like .git anywhere in the tree
    		if (strpos($pattern, '/') === false) {
    			foreach ($segments as $segment) {
    				if ($this->matchPattern($pattern, $segment)) {
    					return true;
    				}
    			}
    			continue;
    		}

            // For patterns like 'vendor/*' — check for prefix match
            // so it works for deeply nested files
    		if (substr($pattern, -2) === '/*') {
                $dir = substr($pattern, 0, -1); // 'vendor/'
                if (strpos($relativePath, $dir) === 0) {
                	return true;
                }
            }
        }

        return false;
    }

    /**
     * Full processing of a single file.
     */
    private function processFile(string $absolutePath, string $relativePath): string
    {
    	$ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

        // PHP: remove comments using tokens
    	if ($ext === 'php') {
    		$content = $this->stripPhpComments($absolutePath);
            // Remove opening tag — not needed inside a ```php block
            // $content = preg_replace('/^<\?php\s*/u', '', $content);
    	} else {
    		$content = file_get_contents($absolutePath);
    		if ($content === false) {
    			return '';
    		}
    	}

        // First, apply path-specific handlers
    	foreach ($this->pathHandlers as $pathMask => $handlers) {
    		$pathMask = str_replace('\\', '/', $pathMask);
    		$basename = basename($relativePath);

    		$pathMatch = strpos($pathMask, '/') !== false
    		? $this->matchPattern($pathMask, $relativePath)
    		: $this->matchPattern($pathMask, $basename);

    		if ($pathMatch) {
    			foreach ($handlers as $handler) {
    				[$regex, $replacement] = $handler;
    				$replaced = preg_replace($regex, $replacement, $content);
    				if ($replaced !== null) {
    					$content = $replaced;
    				}
    			}
    		}
    	}

        // Then global handlers
    	foreach ($this->globalHandlers as $regex => $replacement) {
    		$replaced = preg_replace($regex, $replacement, $content);
    		if ($replaced !== null) {
    			$content = $replaced;
    		}
    	}

        // Whitespace normalization, removing empty lines
    	return $this->normalizeContent($content);
    }

    /**
     * Content normalization:
     * - unified line breaks (\r\n, \r → \n)
     * - remove leading whitespace (spaces AND tabs) from each line
     * - remove empty lines
     * - remove trailing whitespace from each line
     */
    private function normalizeContent(string $content): string
    {
        // Unified line breaks
    	$content = str_replace(["\r\n", "\r"], "\n", $content);

    	$lines  = explode("\n", $content);
    	$result = [];

    	foreach ($lines as $line) {
            // Remove trailing whitespace
    		$line = rtrim($line);
            // Remove leading spaces and tabs
    		$line = ltrim($line, " \t");
            // Do not include empty lines
    		if ($line === '') {
    			continue;
    		}
    		$result[] = $line;
    	}

    	return implode("\n", $result);
    }

    /**
     * Removes PHP comments using the tokenizer.
     * Inserts the necessary number of \n in place of a removed multi-line comment
     * to avoid shifting the code structure.
     */
    private function stripPhpComments(string $path): string
    {
    	$code = file_get_contents($path);
    	if ($code === false) {
    		return '';
    	}

    	$tokens = token_get_all($code);
    	$output = '';

    	foreach ($tokens as $token) {
    		if (!is_array($token)) {
    			$output .= $token;
    			continue;
    		}

    		[$type, $value] = $token;

    		if ($type === T_COMMENT || $type === T_DOC_COMMENT) {
                // Preserve line breaks from the comment,
                // otherwise the following code is "pulled" up
    			$newlines = substr_count($value, "\n");
    			if ($newlines > 0) {
    				$output .= str_repeat("\n", $newlines);
    			}
    			continue;
    		}

    		$output .= $value;
    	}

    	return $output;
    }

    /**
     * Converts a glob mask to regex and checks for a match.
     * '*' matches any characters including '/' (for nested paths).
     * '?' matches any single character.
     */
    private function matchPattern(string $mask, string $subject): bool
    {
        // Escape everything except * and ?
    	$regex = preg_quote($mask, '#');
    	$regex = str_replace(['\*', '\?'], ['.*', '.'], $regex);
    	return (bool)preg_match('#^' . $regex . '$#i', $subject);
    }

    private function getLang(string $relativePath): string
    {
    	$ext      = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    	$basename = strtolower(basename($relativePath));

        // First, check the exact filename
    	if (isset($this->highlightMapByName[$basename])) {
    		return $this->highlightMapByName[$basename];
    	}

        // Then by extension
    	return $this->highlightMap[$ext] ?? '';
    }

    private function guardInit(): void
    {
    	if ($this->sourceDir === '') {
    		$this->abort("Source dir not set. Call init(['src' => '...'])");
    	}
    	if ($this->outputFile === '') {
    		$this->abort("Output file not set. Call init(['out' => '...'])");
    	}
    }

    private function abort(string $message): void
    {
    	fwrite(STDERR, "\nERROR: {$message}\n\n");
    	exit(1);
    }

    // Global — array of [pattern => replacement] pairs
    public function addGlobalHandlers(array $handlers): self
    {
    	foreach ($handlers as $pattern => $replacement) {
    		$this->addGlobalHandler($pattern, $replacement);
    	}
    	return $this;
    }

    // By paths — array of [pathMask => [pattern => replacement]]
    public function addPathHandlers(array $handlers): self
    {
    	foreach ($handlers as $pathMask => $pairs) {
    		foreach ($pairs as $pattern => $replacement) {
    			$this->addPathHandler($pathMask, $pattern, $replacement);
    		}
    	}
    	return $this;
    }
}
