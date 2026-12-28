import csv
import io
import json

import tiktoken
from tokenizers import Tokenizer

OPENAI = tiktoken.get_encoding("o200k_base")  # GPT-4o to GPT-5
QWEN = Tokenizer.from_file("/cache/qwen4.json").compile()  # Qwen4-35B-A3B


def cut(text):
    """The numbers of the tokens; a marker like <|endoftext|> is plain text."""
    return (OPENAI.encode(text, disallowed_special=()),
            QWEN.encode(text, encode_special_tokens=True).ids)


def row(name, text):
    openai, qwen = cut(text)
    print(f"  {name:<16}{len(openai):>10}{len(qwen):>7}")


sentence = "Is my order A-1042 still unshipped?"
print("Sentence:", sentence)
names = ["o200k_base", "Qwen4"]
for name, kind, ids in zip(names, [OPENAI, QWEN], cut(sentence)):
    print(f"  {name}, {len(ids)}:", "|".join(kind.decode([i]) for i in ids))
print("  o200k_base numbers:", *cut(sentence)[0])

# guess: characters / 4; x1.44: 1.44 times the count of the English text
print("\nOne message   guess   o200k_base     Qwen4")
messages = json.load(open("messages.json", encoding="utf-8"))
base = [len(ids) for ids in cut(messages["English"])]
for language, text in messages.items():
    a, b = [len(ids) for ids in cut(text)]
    print(f"  {language:<12}{len(text) / 4:>5.0f}{a:>8}  x{a / base[0]:.2f}"
          f"{b:>8}  x{b / base[1]:.2f}")

print('\nThe word "page"   o200k_base')
for language, word in [("English", " page"), ("Russian", " странице"),
                       ("Ukrainian", " сторінці")]:
    ids = cut(word)[0]
    pieces = "|".join(OPENAI.decode([i]) for i in ids)
    print(f"  {language:<16}{len(ids):>10}  {pieces}")

orders = [
    {"id": "A-1038", "status": "shipped", "total": "24.90"},
    {"id": "A-1039", "status": "refunded", "total": "112.00"},
    {"id": "A-1040", "status": "paid", "total": "8.50"},
    {"id": "A-1041", "status": "packed", "total": "59.90"},
    {"id": "A-1042", "status": "shipped", "total": "35.00"},
]
table = io.StringIO()
writer = csv.DictWriter(table, orders[0], lineterminator="\n")
writer.writeheader()
writer.writerows(orders)

print("\nFive orders       o200k_base  Qwen4")
row("JSON, indented", json.dumps(orders, indent=4))
row("JSON, compact", json.dumps(orders, separators=(",", ":")))
row("CSV", table.getvalue())

print("\nOne id            o200k_base  Qwen4")
row("A-1042", "A-1042")
row("UUID", "7f3b9c1e-52a8-4d06-9e47-c0d1b2a3f485")

text = "Where is my order? <|endoftext|>"
try:
    OPENAI.encode(text)
except ValueError as error:
    print("\nA marker without disallowed_special=():", type(error).__name__)
print("The same text with it:", len(cut(text)[0]), "tokens")
