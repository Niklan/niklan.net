<?php

declare(strict_types=1);

namespace App\PhpCsFixer\Fixer;

use PhpCsFixer\Fixer\ConfigurableFixerInterface;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerConfiguration\FixerConfigurationResolver;
use PhpCsFixer\FixerConfiguration\FixerConfigurationResolverInterface;
use PhpCsFixer\FixerConfiguration\FixerOptionBuilder;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\WhitespacesFixerConfig;
use SplFileInfo;

/**
 * Breaks the arguments of an attribute onto one line each when the attribute
 * does not fit the configured line length (indentation included):
 *
 * @code
 * #[Route(path: '/admin/privacy-policy', name: 'app.privacy', methods: ['GET'])]
 * @endcode
 *
 * becomes
 *
 * @code
 * #[Route(
 *   path: '/admin/privacy-policy',
 *   name: 'app.privacy',
 *   methods: ['GET'],
 * )]
 * @endcode
 *
 * Only breaks, never joins: an attribute that is multiline already (written
 * by hand, or by an earlier run) is left as it is, and arguments themselves
 * (arrays, nested calls) stay on their line. A lone argument is not moved
 * either: it would only trade one long line for three.
 */
final class AttributeArgumentsFixer extends AbstractFixer implements ConfigurableFixerInterface, WhitespacesAwareFixerInterface {

  private const int DEFAULT_LINE_LENGTH = 80;
  private const array OPENING = ['(', '[', '{'];
  private const array CLOSING = [')', ']', '}'];

  private WhitespacesFixerConfig $whitespacesConfig;

  /**
   * @var array{line_length: int}
   */
  private array $configuration = ['line_length' => self::DEFAULT_LINE_LENGTH];

  public function getName(): string {
    return 'App/attribute_arguments_multiline';
  }

  public function getDefinition(): FixerDefinitionInterface {
    return new FixerDefinition(
      summary: 'An attribute longer than the configured line length (indentation included) gets one argument per line, unless it has a single argument.',
      codeSamples: [
        new CodeSample(
          code: <<<'PHP'
            <?php

            #[Route(path: '/admin/privacy-policy', name: 'app.privacy', methods: ['GET'])]
            final class Foo {}

            PHP,
        ),
      ],
    );
  }

  public function configure(array $configuration): void {
    $this->configuration = $this->getConfigurationDefinition()->resolve($configuration);
  }

  public function getConfigurationDefinition(): FixerConfigurationResolverInterface {
    return new FixerConfigurationResolver([
      (new FixerOptionBuilder('line_length', 'An attribute whose line is longer than this is broken, one argument per line.'))
        ->setAllowedTypes(['int'])
        ->setDefault(self::DEFAULT_LINE_LENGTH)
        ->getOption(),
    ]);
  }

  public function setWhitespacesConfig(WhitespacesFixerConfig $config): void {
    $this->whitespacesConfig = $config;
  }

  public function isCandidate(Tokens $tokens): bool {
    return $tokens->isTokenKindFound(\T_ATTRIBUTE);
  }

  protected function applyFix(SplFileInfo $file, Tokens $tokens): void {
    // From the end, so that a fix does not move the attributes still to visit.
    for ($index = $tokens->count() - 1; $index >= 0; --$index) {
      if (!$tokens[$index]->isGivenKind(\T_ATTRIBUTE)) {
        continue;
      }

      $this->fixAttribute($tokens, $index);
    }
  }

  private function fixAttribute(Tokens $tokens, int $open): void {
    $close = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_ATTRIBUTE, $open);
    $group = $this->text($tokens, $open, $close);
    if (\str_contains($group, "\n")) {
      return;
    }

    $prefix = $this->textBeforeOnLine($tokens, $open);
    if (\mb_strlen($prefix . $group) <= $this->configuration['line_length']) {
      return;
    }

    $indent = \substr($prefix, 0, \strlen($prefix) - \strlen(\ltrim($prefix)));
    foreach (\array_reverse($this->argumentLists($tokens, $open, $close)) as [$parenOpen, $parenClose]) {
      $this->breakArguments($tokens, $parenOpen, $parenClose, $indent);
    }
  }

  /**
   * The `(` ... `)` pairs that belong to the attributes of the group itself,
   * not the ones nested in an argument.
   *
   * @return list<array{int, int}>
   */
  private function argumentLists(Tokens $tokens, int $open, int $close): array {
    $lists = [];
    $depth = 0;
    $start = null;
    for ($index = $open + 1; $index < $close; ++$index) {
      $content = $tokens[$index]->getContent();
      if (\in_array($content, self::OPENING, TRUE) && !$tokens[$index]->isGivenKind(\T_CONSTANT_ENCAPSED_STRING)) {
        if ($depth === 0 && $content === '(') {
          $start = $index;
        }
        ++$depth;
      }
      elseif (\in_array($content, self::CLOSING, TRUE) && !$tokens[$index]->isGivenKind(\T_CONSTANT_ENCAPSED_STRING)) {
        --$depth;
        if ($depth === 0 && $content === ')' && $start !== null) {
          $lists[] = [$start, $index];
          $start = null;
        }
      }
    }

    return $lists;
  }

  private function breakArguments(Tokens $tokens, int $open, int $close, string $indent): void {
    $arguments = $this->arguments($tokens, $open, $close);
    if (\count($arguments) < 2) {
      return;
    }

    $lineEnding = $this->whitespacesConfig->getLineEnding();
    $step = $indent . $this->whitespacesConfig->getIndent();
    $replacement = [];
    foreach ($arguments as $argument) {
      $replacement[] = new Token([\T_WHITESPACE, $lineEnding . $step]);
      \array_push($replacement, ...$argument);
      $replacement[] = new Token(',');
    }
    $replacement[] = new Token([\T_WHITESPACE, $lineEnding . $indent]);

    $tokens->clearRange($open + 1, $close - 1);
    $tokens->insertAt($open + 1, $replacement);
  }

  /**
   * The argument tokens of a list, split at its own commas, without the
   * whitespace around them.
   *
   * @return list<list<\PhpCsFixer\Tokenizer\Token>>
   */
  private function arguments(Tokens $tokens, int $open, int $close): array {
    $arguments = [];
    $current = [];
    $depth = 0;
    for ($index = $open + 1; $index < $close; ++$index) {
      $token = $tokens[$index];
      $content = $token->getContent();
      $isString = $token->isGivenKind(\T_CONSTANT_ENCAPSED_STRING);
      if (!$isString && \in_array($content, self::OPENING, TRUE)) {
        ++$depth;
      }
      elseif (!$isString && \in_array($content, self::CLOSING, TRUE)) {
        --$depth;
      }

      if ($depth === 0 && $content === ',' && !$isString) {
        $arguments[] = $current;
        $current = [];
        continue;
      }

      $current[] = $token;
    }
    $arguments[] = $current;

    $trimmed = [];
    foreach ($arguments as $argument) {
      $argument = $this->trim($argument);
      if ($argument !== []) {
        $trimmed[] = $argument;
      }
    }

    return $trimmed;
  }

  /**
   * @param list<\PhpCsFixer\Tokenizer\Token> $tokens
   *
   * @return list<\PhpCsFixer\Tokenizer\Token>
   */
  private function trim(array $tokens): array {
    while ($tokens !== [] && $tokens[0]->isWhitespace()) {
      \array_shift($tokens);
    }
    while ($tokens !== [] && \end($tokens)->isWhitespace()) {
      \array_pop($tokens);
    }

    return \array_values($tokens);
  }

  private function text(Tokens $tokens, int $from, int $to): string {
    $text = '';
    for ($index = $from; $index <= $to; ++$index) {
      $text .= $tokens[$index]->getContent();
    }

    return $text;
  }

  /**
   * What stands on the line before the token: the indentation and anything
   * else in front of it.
   */
  private function textBeforeOnLine(Tokens $tokens, int $index): string {
    $text = '';
    for ($previous = $index - 1; $previous >= 0; --$previous) {
      $content = $tokens[$previous]->getContent();
      $newline = \strrpos($content, "\n");
      if ($newline !== false) {
        return \substr($content, $newline + 1) . $text;
      }

      $text = $content . $text;
    }

    return $text;
  }

}
