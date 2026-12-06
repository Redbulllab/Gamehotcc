---
slug: gomoku-rules-and-strategy
title: Gomoku Rules and Strategy: How to Win Five in a Row (2026)
description: Gomoku rules explained, plus the five in a row strategy that wins: open threes, fours, four-three forks, smart openings and defence. Practise free online.
date: 2026-11-22
cover: co-caro
games: co-caro, co-vua, duong-ong-lang-que, thung-lung-keo, ghep-quan-tu-dau, lan-bi-me-cung
categories: board, puzzle, strategy
---
Gomoku rules fit in one sentence: two players take turns placing their marks (stones, or X and O) on a grid, and the first to get **five in a row** horizontally, vertically or diagonally wins. Learning how to win gomoku against a good opponent, though, is a different story.

The secret is threats. Winning players don't just extend lines; they build an open three, turn it into a four, and set up a fork that creates two threats at once so the opponent can only block one. This guide covers the rules and their common variants, the threat concepts every five in a row strategy is built on, plus opening and defence tips. Then you can test them for free in our [Gomoku Five](game:co-caro) game.

## Gomoku rules: the basics

- **Board:** traditionally a 15×15 grid (a 19×19 Go board is also common). Casual paper games are often played on an open grid with no edges at all.
- **Players:** two. One plays black stones or X, the other white stones or O. The first player (black, or X) moves first.
- **Turns:** place one mark per turn on any empty intersection or cell. Marks are never moved or removed.
- **Winning:** the first player to make an unbroken line of five wins: across, down or diagonally.
- **Draw:** if the board fills up with no winner, the game is a draw (rare on a 15×15 board).

## Common gomoku variants

Moving first is a big advantage. Computer analysis in the 1990s showed that in freestyle gomoku on a 15×15 board the first player can always force a win with perfect play. That is why several variants exist to balance things out.

| Variant | What counts as a win | Notes |
|---|---|---|
| Freestyle | Five or more in a row | Simplest version, very attacking |
| Standard (exactly five) | Exactly five; six or more ("overline") doesn't win | Used in many gomoku tournaments |
| Blocked ends ("chặn 2 đầu", Vietnam) | A five sealed at both ends by the opponent doesn't count | The everyday rule for caro in Vietnam |
| Renju | Exactly five for the first player, with restrictions | First player may not make double-threes, double-fours or overlines |

The blocked-ends rule changes defence a lot. Under it, a line like `O X X X X X O` (five X's with an O on each end) is **not** a win. So a defender who caps one end of a line early has done half the work, and attackers must make sure at least one end of their five stays open.

## Threat concepts: the language of gomoku strategy

In the patterns below, `X` is your mark, `O` is the opponent's and `.` is an empty cell.

### Open three

`. X X X .` with empty space on both ends is an **open three**. If your opponent ignores it, you play one more mark to make an open four, which wins. So an open three is a threat that must be answered. A broken three like `. X . X X .` is just as dangerous and easier to miss.

### Four

Any line where one more mark makes five is a **four**, for example `O X X X X .` or `X X . X X`. It must be blocked immediately. A **closed four** (one end already blocked) can be stopped with one move.

### Open four

`. X X X X .` has two winning squares. The opponent can block only one, so an **open four means the game is over**. Most wins come from turning an unanswered open three into an open four.

### Forks: four-three, three-three and four-four

A fork is one move that creates two threats at once.

- **Four-three (4-3):** a four and an open three together. The opponent must block the four, then you turn the three into an open four. This is the most reliable winning pattern.
- **Double three (3-3):** two open threes at once. The opponent can block only one. (Forbidden for the first player in renju.)
- **Double four (4-4):** two fours at once; two winning squares, only one block.

A powerful technique is **victory by continuous fours**: you play four after four, each one forcing a block, until the last one creates a fork the opponent can't stop. Because every move forces a reply, the opponent never gets a free move to counter-attack.

## How to win gomoku: opening tips

1. **Start near the centre.** Central stones can grow in all eight directions; edge stones can't.
2. **Play close and diagonal.** Diagonal shapes are harder for beginners to see and connect in several directions at once.
3. **Build in more than one direction.** A stone that belongs to two potential lines is worth far more than one extending a single long line.
4. **Keep the initiative.** The player making threats dictates the game. If you can create an open three while blocking, do it.
5. **Don't rush to make long lines.** Four marks in a row with both ends capped are useless. Aim for open, flexible shapes instead.

## Defence: how not to lose

- **Always block fours at once.** No exceptions, unless you can win immediately yourself.
- **Answer open threes**, preferably on the side that also helps your own shape or cuts more of the opponent's space.
- **Scan for forks before they happen.** Look for empty cells where two of the opponent's lines cross; taking that cell early often kills the attack.
- **Counter-attack with tempo.** If you can make a four while defending, the opponent must answer you, and the initiative switches.
- **Under blocked-ends rules, cap one end early.** A line already capped on one side is much weaker: if it is squeezed between your marks, like `O X X X X . O`, even filling the gap only makes a five sealed at both ends, which doesn't count.

## Practise with our Gomoku Five game

Reading patterns is one thing; spotting them in a real game is another. Our [Gomoku Five](game:co-caro) is a free browser game made for exactly that kind of practice.

{{games:co-caro}}

- **Four AI levels:** Easy, Normal, Hard and Master. Start on Easy to practise open threes, then try to beat the Master with four-three traps.
- **Three rule sets:** Freestyle, Blocked Ends (a five sealed on both ends doesn't count) and Renju Lite, where X can't make double-threes or double-fours and six doesn't count.
- **40 "win in N moves" puzzles**, from warm-up to brain-burner, which are perfect training for forks and continuous-four attacks.
- **Local 2-player mode** on a classic 15×15 board or an unlimited board you can drag and zoom.
- **Hints and undo** when playing the AI, a nostalgic ballpoint-on-notebook theme or a neon theme, plus a [leaderboard](page:leaderboard) and achievements synced to your account.

On desktop, click a cell to place a mark, scroll to zoom and drag to pan. On mobile, tap once to preview and tap again to place.

## More games for strategic thinkers

If you like reading ahead, you will probably enjoy [Chess](game:co-vua) too; our [beginner's guide to chess](post:how-to-play-chess) explains every rule. For relaxed brain teasers, try [Village Pipes](game:duong-ong-lang-que), [Sugar Valley](game:thung-lung-keo) or [Marble Maze Quest](game:lan-bi-me-cung), and for team-building tactics there's [Merge Battle Tactics](game:ghep-quan-tu-dau).

{{games:co-vua,duong-ong-lang-que,ghep-quan-tu-dau}}

Find more in our [board games](category:board), [puzzle games](category:puzzle) and [strategy games](category:strategy) sections.

## Conclusion

Gomoku is about threats, not long lines. Learn the rules and the variant you're playing, make open threes that force replies, set up four-three forks, and never let an opponent's four go unanswered. Then open [Gomoku Five](game:co-caro), pick a rule set and see how many levels you can beat. It's free and runs right in your browser.
