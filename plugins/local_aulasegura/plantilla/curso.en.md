---
titulo: Course title
---

Course introduction (shown on the course page): what people will learn, who it is for and why it matters. It can contain **bold text**, lists and links.

This file is the English version of `curso.md`. It must have the same structure as the main file: the same lessons, the same questions and the same correct options, in the same order. Only the `titulo` header key is used here; all other settings come from `curso.md`. Highlighted blocks can be written with their English names (`warning`, `important`, `tip`, `example`, `note`) or their Spanish names.

# First lesson

Each level-1 heading (`# `) is a lesson and becomes a page of the course. Lessons are unlocked in order.

Inside a lesson you can use level-2 subheadings, lists, tables, images and highlighted blocks.

## A subheading

- List item
- Another item

| Column A | Column B |
|----------|----------|
| Value 1  | Value 2  |

![Image description](media/ejemplo.png)

:::warning Optional block title
Yellow warning block.
:::

:::important
Red block for what is essential.
:::

:::tip
Green block for recommendations.
:::

:::example Case study
Grey block for examples and real cases.
:::

:::note
Blue block for clarifications.
:::

# Second lesson with video

A video included in the package (media/ folder):

:::video media/video-ejemplo.mp4 Video title

A video published on another platform (YouTube, Vimeo or Microsoft Stream):

:::video https://www.youtube.com/watch?v=XXXXXXXXXXX Video title

An audio file:

:::audio media/podcast.mp3 Audio title

# Quiz

## Question with a single correct answer
- [ ] Wrong option
- [x] Correct option
- [ ] Wrong option
> Explanation shown when reviewing the attempt.

## Question with several correct answers (Select all that apply)
- [x] Correct
- [x] Correct
- [ ] Wrong
- [ ] Wrong
> In multiple-answer questions, selecting a wrong option cancels the question.

## True or false: statement to evaluate.
- [x] True
- [ ] False
> Explanation.

## Fourth question
- [ ] A
- [ ] B
- [x] C
> Explanation.

## Fifth question
- [x] A
- [ ] B
> Explanation.
