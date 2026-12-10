/**
 * Shell store — `$store.shell`: whether the sidebar is open over the page
 * (the drawer on phones, the full sidebar over the rail on tablets). The
 * header's menu button, the sidebar and its backdrop share it.
 */
export default function shellStore() {
    return {
        drawer: false,

        openDrawer() {
            this.drawer = true;
        },

        closeDrawer() {
            this.drawer = false;
        },

        toggleDrawer() {
            this.drawer = !this.drawer;
        },
    };
}
