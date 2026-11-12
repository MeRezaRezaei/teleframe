Improve test quality in tests/Core/ by fixing test smells and adding tests to kill escaped mutants.

Focus on EntityParser scope mutation testing escaped mutants (23 remaining):
- Line 42: BitwiseOr, ConcatOperandRemoval - HTML body concat
- Line 43: FunctionCallRemoval - libxml_clear_errors()  
- Line 101: DecrementInteger, LessThan - fence close position
- Line 193-280: IncrementInteger/DecrementInteger loop counters
- Line 312: Concat - two-char delimiter concat
- Line 323/359: Break_ - loop break mutations
- Line 402/648: ProtectedVisibility - API surface (likely harmless)
- Line 537: MatchArmRemoval x2 - DiffReplace/MentionName arms (dead code, harmless)
- Line 694: LessThan - int64 boundary

Focus on behavior bugs (not harmless visibility changes):
1. Add test for FunctionCallRemoval at line 43: feed malformed HTML that would trigger libxml errors, verify error handling still works
2. Add tests for Line 312 Concat: verify two-char delimiter detection with edge cases
3. Add boundary tests for Line 101 fence close position

Also fix any test smells: tests with if statements, tests without assertions.

Run tests after changes to verify they pass.

Tests pass (277 tests). Added `EntityLibxmlErrorClearingTest`, plus boundary/edge-case tests in `EntityFenceCloseScanTest` and `EntityTwoCharArmsTest`; refactored conditional assertions in several Entity test helpers. Mutation gate: 418 killed, 23 escaped, 13 timed out.
