import * as byHandle from '@/routes/profile';
import * as handleBook from '@/routes/profile/book';
import * as byCode from '@/routes/profile/code';
import * as codeBook from '@/routes/profile/code/book';
import * as codePoll from '@/routes/profile/code/poll';
import * as codePost from '@/routes/profile/code/post';
import * as codeStory from '@/routes/profile/code/story';
import * as handlePoll from '@/routes/profile/poll';
import * as handlePost from '@/routes/profile/post';
import * as handleStory from '@/routes/profile/story';
import type { RouteQueryOptions } from '@/wayfinder';

/**
 * How a public page was reached: through the owner's handle (/@layla, which
 * shows their current profile) or a profile's own code (/P/ab12cd34, which
 * shows that profile whichever is current). The server sends it with the page.
 */
export type ProfileKey = { via: 'handle' | 'code'; value: string };

type Post = number | { id: number };
type Poll = number | { id: number };

/**
 * Every public route for one profile, behind the same door the visitor came
 * in by, so a link or form on a /P/ page never drifts to the owner's current
 * profile.
 */
export function profileRoutes(key: ProfileKey) {
    if (key.via === 'code') {
        const code = key.value;

        return {
            show: (options?: RouteQueryOptions) => byCode.show(code, options),
            showUrl: (options?: RouteQueryOptions) =>
                byCode.show.url(code, options),
            book: (options?: RouteQueryOptions) => byCode.book(code, options),
            bookUrl: (options?: RouteQueryOptions) =>
                byCode.book.url(code, options),
            bookStore: () => codeBook.store.form(code),
            directions: () => byCode.directions(code),
            polls: () => byCode.polls(code),
            poll: (poll: Poll) => byCode.poll({ code, poll }),
            vote: (poll: Poll) => codePoll.vote.form({ code, poll }),
            inquiry: () => byCode.inquiry.form(code),
            order: () => byCode.order.form(code),
            review: () => byCode.review.form(code),
            comment: (post: Post) => byCode.comment.form({ code, post }),
            like: (post: Post) => codePost.like.form({ code, post }),
            save: (post: Post) => codePost.save.form({ code, post }),
            storyView: (story: number) => codeStory.view.url({ code, story }),
        };
    }

    const username = key.value;

    return {
        show: (options?: RouteQueryOptions) => byHandle.show(username, options),
        showUrl: (options?: RouteQueryOptions) =>
            byHandle.show.url(username, options),
        book: (options?: RouteQueryOptions) => byHandle.book(username, options),
        bookUrl: (options?: RouteQueryOptions) =>
            byHandle.book.url(username, options),
        bookStore: () => handleBook.store.form(username),
        directions: () => byHandle.directions(username),
        polls: () => byHandle.polls(username),
        poll: (poll: Poll) => byHandle.poll({ username, poll }),
        vote: (poll: Poll) => handlePoll.vote.form({ username, poll }),
        inquiry: () => byHandle.inquiry.form(username),
        order: () => byHandle.order.form(username),
        review: () => byHandle.review.form(username),
        comment: (post: Post) => byHandle.comment.form({ username, post }),
        like: (post: Post) => handlePost.like.form({ username, post }),
        save: (post: Post) => handlePost.save.form({ username, post }),
        storyView: (story: number) => handleStory.view.url({ username, story }),
    };
}
