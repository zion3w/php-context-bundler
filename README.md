This is a useful tool for those working with LLMs (Gemini, ChatGPT, Claude), as it allows you to quickly gather the entire project context into one structured file while saving tokens and maintaining security.

---

# PHP Context Bundler (for LLMs)

Packages your entire project into a single .md file for uploading to LLM models.

**PHP Context Bundler** is a lightweight PHP utility designed to automatically assemble your project's source code into a single structured Markdown file (complete with relative paths and file content).

This tool is perfect for preparing context before sending it to Large Language Models (LLMs) such as Google Gemini, ChatGPT, Claude, or DeepSeek. It helps models better understand your application's structure and logic by providing code in a clean and compact format without requiring direct access to your source files.

## ✨ Key Features

*   **Recursive Search:** Scans the project and collects files based on specified masks.
*   **Token Optimization:** Automatically removes PHP comments (`T_COMMENT`, `T_DOC_COMMENT`) and unnecessary empty lines, preserving code structure while minimizing size.
*   **Security (Masking):** A flexible system for replacing sensitive data (passwords, tokens, API keys) using regular expressions.
*   **Syntax Highlighting:** Automatically adds syntax highlighting blocks (php, js, json, sql, etc.) for better readability within the AI interface.
*   **Flexible Filters:** Support for inclusion masks and exclusion patterns (e.g., easily skip `vendor`, `node_modules`, or `.git`).
*   **CLI Interface:** Runs directly from your terminal.

## 🚀 Requirements

*   PHP 7.4 or higher.
*   Compatible with Windows, Linux, and macOS.

## 🛠 Installation and Usage

1.  Download the `build_project_into_md.php` file to your project root.
2.  Configure the settings inside the file (paths, file masks, exclusions).
3.  Run the script via terminal:

```bash
php build_project_into_md.php
```

Upon completion, a `project.md` file containing a full dump of your code will be generated in the root directory.

## ⚙️ Configuration

### Basic Configuration
```php
$builder->init([
    'src' => __DIR__ . '/src',          // Path to source code
    'out' => __DIR__ . '/project.md',   // Output file
]);
```

### Masks and Exclusions
```php
$builder->setFileMasks(['*.php', '*.json', '.htaccess']);

$builder->setExcludePatterns([
    'vendor/*',
    'node_modules/*',
    '*.log',
    'config/secrets.php'
]);
```

### Data Masking
You can hide any sensitive data before it is written to the MD file:
```php
$builder->addGlobalHandlers([
    '/token/i' => '[HIDDEN]',
    '/\'password\'\s*=>\s*\'[^\']*\'/' => "'password' => '[HIDDEN]'",
]);
```

## 📄 License

MIT License. Feel free to use and modify this script for your own needs.

---

### Why is this useful for developers?
1.  **Time Saving:** No need to manually copy and paste multiple files.
2.  **Cost/Limit Efficiency:** Removing comments and extra whitespace can reduce the volume of transmitted text (tokens) by 20-40%.
3.  **Security:** Regular expressions ensure that your real API keys or database passwords do not "leak" into the AI cloud.

This tool is particularly valuable for Full Stack PHP developers who do not want to grant AI models direct access to their source files, or those who prefer working via the AI's web interface (e.g., using Gemini Gems or uploading a single(or more) project file).