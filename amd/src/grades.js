/**
 * Puts each quiz's and assignment's grade on the course page, and opens its details in a popup.
 *
 * The summaries load after the page, so working them out never holds it up.
 * The course editor re-renders an activity when it changes; an observer puts
 * the summary back. Relies on the course format's markup: li[data-for="cmitem"]
 * around each activity, with .activity-name-area and .activityname inside it.
 *
 * @module local_inlinegrades/grades
 */

import {call as fetchMany} from 'core/ajax';
import Log from 'core/log';
import Modal from 'core/modal';
import Notification from 'core/notification';

const SUMMARY = '[data-region="local_inlinegrades-summary"]';

const summaries = new Map();
let placement = 'below';

const activity = (cmid) => document.querySelector(`li[data-for="cmitem"][data-id="${cmid}"]`);

const place = (cmid) => {
    const item = activity(cmid);
    if (!item || item.querySelector(SUMMARY)) {
        return;
    }
    const target = (placement === 'inline' && item.querySelector('.activityname'))
        || item.querySelector('.activity-name-area')
        || item.querySelector('.activity-item')
        || item;
    target.insertAdjacentHTML('beforeend', summaries.get(cmid));
};

const placeAll = () => summaries.forEach((html, cmid) => place(cmid));

const observe = () => {
    const content = document.querySelector('.course-content');
    if (!content) {
        return;
    }
    let pending = false;
    new MutationObserver(() => {
        if (pending) {
            return;
        }
        pending = true;
        window.requestAnimationFrame(() => {
            pending = false;
            placeAll();
        });
    }).observe(content, {childList: true, subtree: true});
};

const openDetails = async(button) => {
    const body = fetchMany([{
        methodname: 'local_inlinegrades_get_details',
        args: {cmid: Number(button.dataset.cmid)},
    }])[0].then(({html}) => html);

    const modal = await Modal.create({
        title: button.dataset.title,
        body,
        large: true,
        show: true,
        removeOnClose: true,
        returnElement: button,
    });
    body.catch((error) => {
        modal.destroy();
        Notification.exception(error);
    });
};

/**
 * @param {object} config
 * @param {number} config.courseid
 * @param {string} config.placement below or inline
 */
export const init = async(config) => {
    placement = config.placement;

    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="local_inlinegrades-details"]');
        if (button) {
            e.preventDefault();
            openDetails(button);
        }
    });

    try {
        const response = await fetchMany([{
            methodname: 'local_inlinegrades_get_summaries',
            args: {courseid: config.courseid},
        }])[0];
        response.items.forEach(({cmid, html}) => summaries.set(cmid, html));
        placeAll();
        observe();
    } catch (error) {
        // Grades are extra on this page; a failure should not get in the way of the course.
        Log.error(error);
    }
};
