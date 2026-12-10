/**
 * Registers every Alpine component of the framework. Components keep their
 * logic in these modules and templates only reference names, which keeps
 * the markup compatible with Livewire's CSP-safe build (decision D9).
 */
import combobox from '../forms/combobox';
import datePicker from '../forms/date-picker';
import dateRangePicker from '../forms/date-range-picker';
import fileUpload from '../forms/file-drop';
import iconPicker from '../forms/icon-picker';
import imageUpload from '../forms/image-upload';
import indeterminate from '../forms/indeterminate';
import multiSelect from '../forms/multi-select';
import numberField from '../forms/number-field';
import passwordField from '../forms/password-field';
import richEditor from '../forms/rich-editor';
import saveBar from '../forms/save-bar';
import slugField from '../forms/slug-field';
import textArea from '../forms/text-area';
import textField from '../forms/text-field';
import translatable from '../forms/translatable';
import { barChart, donutChart, lineChart } from '../data/charts';
import countUp from '../data/count-up';
import sortableItem from '../data/sortable-item';
import sortableList from '../data/sortable-list';
import appHeader from '../navigation/header';
import pagination from '../navigation/pagination';
import languageSwitcher from '../navigation/language-switcher';
import { notificationItem, notificationsMenu } from '../navigation/notifications';
import sidebar, { sidebarBackdrop } from '../navigation/sidebar';
import themeSwitcher from '../navigation/theme-switcher';
import tabs from '../navigation/tabs';
import appearanceSettings from '../settings/appearance';
import settingsNav from '../navigation/settings-nav';
import commandPalette from '../overlays/command-palette';
import confirmDialog from '../overlays/confirm';
import dropdown, { menuCheckbox } from '../overlays/dropdown';
import overlay from '../overlays/overlay';
import popover from '../overlays/popover';
import chipRadio from '../micro/chip-radio';
import codeInput from '../micro/code-input';
import processLine from '../micro/process-line';
import promptInput from '../micro/prompt-input';
import segmented from '../micro/segmented';
import selectMenu from '../micro/select-menu';
import taskChip from '../micro/task-chip';
import { toastItem, toastStack } from '../micro/toasts';
import undoButton from '../micro/undo-button';
import dataTable from '../tables/data-table';
import rowMenu from '../tables/row-menu';
import codeBlock from './code-block';
import dismissible from './dismissible';
import imageFallback from './image-fallback';
import liveAnnouncer from './live-announcer';
import platformKey from './platform-key';
import previewFrame from './preview-frame';
import scrollSpy from './scroll-spy';
import splitView from './split-view';

export default function registerComponents(Alpine) {
    Alpine.data('codeBlock', codeBlock);
    Alpine.data('dismissible', dismissible);
    Alpine.data('imageFallback', imageFallback);
    Alpine.data('liveAnnouncer', liveAnnouncer);
    Alpine.data('platformKey', platformKey);
    Alpine.data('previewFrame', previewFrame);
    Alpine.data('splitView', splitView);
    Alpine.data('scrollSpy', scrollSpy);

    // Form controls
    Alpine.data('combobox', combobox);
    Alpine.data('datePicker', datePicker);
    Alpine.data('dateRangePicker', dateRangePicker);
    Alpine.data('fileUpload', fileUpload);
    Alpine.data('iconPicker', iconPicker);
    Alpine.data('imageUpload', imageUpload);
    Alpine.data('indeterminate', indeterminate);
    Alpine.data('multiSelect', multiSelect);
    Alpine.data('numberField', numberField);
    Alpine.data('passwordField', passwordField);
    Alpine.data('richEditor', richEditor);
    Alpine.data('saveBar', saveBar);
    Alpine.data('slugField', slugField);

    Alpine.data('appearanceSettings', appearanceSettings);
    Alpine.data('settingsNav', settingsNav);
    Alpine.data('textArea', textArea);
    Alpine.data('textField', textField);
    Alpine.data('translatable', translatable);

    // Data display
    Alpine.data('barChart', barChart);
    Alpine.data('countUp', countUp);
    Alpine.data('donutChart', donutChart);
    Alpine.data('lineChart', lineChart);
    Alpine.data('sortableItem', sortableItem);
    Alpine.data('sortableList', sortableList);

    // Navigation
    Alpine.data('appHeader', appHeader);
    Alpine.data('pagination', pagination);
    Alpine.data('languageSwitcher', languageSwitcher);
    Alpine.data('notificationsMenu', notificationsMenu);
    Alpine.data('notificationItem', notificationItem);
    Alpine.data('sidebar', sidebar);
    Alpine.data('sidebarBackdrop', sidebarBackdrop);
    Alpine.data('themeSwitcher', themeSwitcher);
    Alpine.data('tabs', tabs);

    // Overlays
    Alpine.data('commandPalette', commandPalette);
    Alpine.data('confirmDialog', confirmDialog);
    Alpine.data('dropdown', dropdown);
    Alpine.data('menuCheckbox', menuCheckbox);
    Alpine.data('overlay', overlay);
    Alpine.data('popover', popover);

    // Micro interactions
    Alpine.data('chipRadio', chipRadio);
    Alpine.data('codeInput', codeInput);
    Alpine.data('processLine', processLine);
    Alpine.data('promptInput', promptInput);
    Alpine.data('segmented', segmented);
    Alpine.data('selectMenu', selectMenu);
    Alpine.data('taskChip', taskChip);
    Alpine.data('toastItem', toastItem);
    Alpine.data('toastStack', toastStack);
    Alpine.data('undoButton', undoButton);

    // Tables
    Alpine.data('dataTable', dataTable);
    Alpine.data('rowMenu', rowMenu);
}
