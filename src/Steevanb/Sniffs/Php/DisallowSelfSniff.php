<?php
/**
 * Disallow self:: for public/protected method calls and constant access. Use static:: instead.
 * self:: is allowed for private methods, private constants, in function parameters,
 * and in constant expressions (attributes, constants, enum cases and property default values),
 * where PHP forbids static::.
 *
 * @see https://www.php.net/manual/en/language.oop5.late-static-bindings.php
 */

declare(strict_types=1);

namespace Steevanb\PhpCodeSniffs\Steevanb\Sniffs\Php;

use PHP_CodeSniffer\{
    Files\File,
    Sniffs\Sniff
};

class DisallowSelfSniff implements Sniff
{
    public function register(): array
    {
        return [T_SELF];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // self in the type or in the default value of a function parameter: allowed.
        if ($this->isInFunctionParameters($phpcsFile, $stackPtr)) {
            return;
        }

        // PHP forbids static:: in constant expressions: self:: is the only valid syntax.
        if ($this->isInConstantExpression($phpcsFile, $stackPtr)) {
            return;
        }

        // Only target self:: (double colon after self).
        $nextPtr = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        if ($nextPtr === false || $tokens[$nextPtr]['code'] !== T_DOUBLE_COLON) {
            return;
        }

        // What follows :: ?
        $memberPtr = $phpcsFile->findNext(T_WHITESPACE, $nextPtr + 1, null, true);
        if ($memberPtr === false) {
            return;
        }

        // self::$property — ignored.
        if ($tokens[$memberPtr]['code'] === T_VARIABLE) {
            return;
        }

        // self::CONSTANT or self::method()
        if ($tokens[$memberPtr]['code'] !== T_STRING) {
            return;
        }

        $afterMemberPtr = $phpcsFile->findNext(T_WHITESPACE, $memberPtr + 1, null, true);
        $isMethodCall = $afterMemberPtr !== false && $tokens[$afterMemberPtr]['code'] === T_OPEN_PARENTHESIS;
        $memberName = $tokens[$memberPtr]['content'];

        if ($isMethodCall) {
            $visibility = $this->findMethodVisibility($phpcsFile, $stackPtr, $memberName);
        } else {
            $visibility = $this->findConstantVisibility($phpcsFile, $stackPtr, $memberName);
        }

        // Private: self:: is allowed.
        if ($visibility === T_PRIVATE) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'Use static:: instead of self:: for public/protected members (Late Static Binding)',
            $stackPtr,
            'NotAllowed'
        );

        if ($fix === true) {
            $phpcsFile->fixer->replaceToken($stackPtr, 'static');
        }
    }

    private function isInFunctionParameters(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();

        if (array_key_exists('nested_parenthesis', $tokens[$stackPtr]) === false) {
            return false;
        }

        foreach (array_keys($tokens[$stackPtr]['nested_parenthesis']) as $openParen) {
            $ownerPtr = $tokens[$openParen]['parenthesis_owner'] ?? null;
            if (
                $ownerPtr !== null
                && in_array($tokens[$ownerPtr]['code'], [T_FUNCTION, T_CLOSURE, T_FN], true)
                && $this->isInNestedCurlyBrackets($phpcsFile, $openParen, $stackPtr) === false
            ) {
                return true;
            }
        }

        return false;
    }

    private function isInConstantExpression(File $phpcsFile, int $stackPtr): bool
    {
        if ($this->isInAttribute($phpcsFile, $stackPtr)) {
            return true;
        }

        return $this->isDirectlyInClassBody($phpcsFile, $stackPtr);
    }

    private function isInAttribute(File $phpcsFile, int $stackPtr): bool
    {
        $attributePtr = $phpcsFile->findPrevious([T_ATTRIBUTE, T_ATTRIBUTE_END], $stackPtr - 1);

        return $attributePtr !== false && $phpcsFile->getTokens()[$attributePtr]['code'] === T_ATTRIBUTE;
    }

    private function isDirectlyInClassBody(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $conditions = $tokens[$stackPtr]['conditions'] ?? [];

        if (in_array(end($conditions), [T_CLASS, T_ANON_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true) === false) {
            return false;
        }

        $classOpen = $tokens[(int) array_key_last($conditions)]['scope_opener'] ?? null;

        return $classOpen !== null && $this->isInNestedCurlyBrackets($phpcsFile, $classOpen, $stackPtr) === false;
    }

    /** The body of a method, of a closure or of a property hook has its own curly brackets. */
    private function isInNestedCurlyBrackets(File $phpcsFile, int $startPtr, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();

        $openPtr = $phpcsFile->findNext(T_OPEN_CURLY_BRACKET, $startPtr + 1, $stackPtr);
        while ($openPtr !== false) {
            if (($tokens[$openPtr]['bracket_closer'] ?? $stackPtr) >= $stackPtr) {
                return true;
            }

            $openPtr = $phpcsFile->findNext(T_OPEN_CURLY_BRACKET, $openPtr + 1, $stackPtr);
        }

        return false;
    }

    /** @return int|null Token code (T_PUBLIC, T_PROTECTED, T_PRIVATE) or null if not found. */
    private function findMethodVisibility(File $phpcsFile, int $stackPtr, string $methodName): int|string|null
    {
        $tokens = $phpcsFile->getTokens();

        $classPtr = $phpcsFile->getCondition($stackPtr, T_CLASS);
        if ($classPtr === false) {
            return null;
        }

        if (
            array_key_exists('scope_opener', $tokens[$classPtr]) === false
            || array_key_exists('scope_closer', $tokens[$classPtr]) === false
        ) {
            return null;
        }

        $classOpen = $tokens[$classPtr]['scope_opener'];
        $classClose = $tokens[$classPtr]['scope_closer'];

        $ptr = $classOpen;
        while ($ptr < $classClose) {
            $ptr = $phpcsFile->findNext(T_FUNCTION, $ptr + 1, $classClose);
            if ($ptr === false) {
                break;
            }

            $namePtr = $phpcsFile->findNext(T_WHITESPACE, $ptr + 1, null, true);
            if ($namePtr === false || $tokens[$namePtr]['content'] !== $methodName) {
                continue;
            }

            return $this->findVisibilityBefore($phpcsFile, $ptr, $classOpen);
        }

        return null;
    }

    private function findConstantVisibility(File $phpcsFile, int $stackPtr, string $constantName): int|string|null
    {
        $tokens = $phpcsFile->getTokens();

        $classPtr = $phpcsFile->getCondition($stackPtr, T_CLASS);
        if ($classPtr === false) {
            return null;
        }

        if (
            array_key_exists('scope_opener', $tokens[$classPtr]) === false
            || array_key_exists('scope_closer', $tokens[$classPtr]) === false
        ) {
            return null;
        }

        $classOpen = $tokens[$classPtr]['scope_opener'];
        $classClose = $tokens[$classPtr]['scope_closer'];

        $ptr = $classOpen;
        while ($ptr < $classClose) {
            $ptr = $phpcsFile->findNext(T_CONST, $ptr + 1, $classClose);
            if ($ptr === false) {
                break;
            }

            // Find the constant name after const (skip type if present).
            $namePtr = $ptr + 1;
            while ($namePtr < $classClose) {
                $namePtr = $phpcsFile->findNext(T_WHITESPACE, $namePtr, null, true);
                if ($namePtr === false) {
                    break;
                }

                if ($tokens[$namePtr]['code'] === T_STRING) {
                    // Check if this is the constant name (followed by =) or a type.
                    $afterName = $phpcsFile->findNext(T_WHITESPACE, $namePtr + 1, null, true);
                    if ($afterName !== false && $tokens[$afterName]['code'] === T_EQUAL) {
                        break;
                    }
                }

                $namePtr++;
            }

            if ($namePtr === false || $tokens[$namePtr]['content'] !== $constantName) {
                continue;
            }

            return $this->findVisibilityBefore($phpcsFile, $ptr, $classOpen);
        }

        return null;
    }

    private function findVisibilityBefore(File $phpcsFile, int $ptr, int $classOpen): int|string
    {
        $tokens = $phpcsFile->getTokens();

        $visibilityPtr = $phpcsFile->findPrevious(
            [T_PUBLIC, T_PROTECTED, T_PRIVATE],
            $ptr - 1,
            $classOpen
        );

        if ($visibilityPtr === false) {
            return T_PUBLIC;
        }

        // Make sure the visibility belongs to this declaration.
        $between = $phpcsFile->findNext(
            [T_FUNCTION, T_VARIABLE, T_CONST, T_SEMICOLON],
            $visibilityPtr + 1,
            $ptr
        );
        if ($between !== false && $between !== $ptr) {
            return T_PUBLIC;
        }

        return $tokens[$visibilityPtr]['code'];
    }
}
