"""Byte pair encoding on seven words: count pairs, merge the top one, repeat."""
from collections import Counter

text = "pack pack packed packed paid paid tracked".split()
words = [list(word) for word in text]


def merge(pieces, pair):
    out = []
    for piece in pieces:
        if out and (out[-1], piece) == pair:
            out[-1] += piece
        else:
            out.append(piece)
    return out


def show(words):
    return ", ".join(sorted({"|".join(word) for word in words}))


print("start:", show(words))
learned = []
for step in range(1, 5):
    pairs = Counter(pair for word in words for pair in zip(word, word[1:]))
    pair, seen = pairs.most_common(1)[0]
    learned.append(pair)
    words = [merge(word, pair) for word in words]
    print(f"{step}: {pair[0]} + {pair[1]}, seen {seen} times:", show(words))

new = list("unpacked")
for pair in learned:
    new = merge(new, pair)
print("a new word:", "|".join(new))
