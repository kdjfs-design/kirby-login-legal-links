/**
 * Panel side of the plugin.
 *
 * k-login-view is extended rather than copied, and the link list is appended to
 * its root element, k-panel-outside, after the component has been mounted. The
 * links appear in every state of the login, because the view covers the
 * password, code, 2FA and reset forms.
 *
 * The list is built as plain DOM elements instead of through the inherited
 * render function. That function differs between the two Panels – Vue 2 passes
 * `h`, Vue 3 passes the compiled template's context – while a DOM node works
 * the same in both and survives Kirby's next template change. Vue leaves nodes
 * it did not create alone when it patches the element.
 */
panel.plugin("kdjfs/login-legal-links", {
    components: {
        "k-login-view": {
            extends: "k-login-view",
            props: {
                legalLinks: { type: Array, default: () => [] },
                legalLinksNewTab: { type: Boolean, default: false },
                legalLinksWarnings: { type: Array, default: () => [] }
            },
            created() {
                // Only filled in debug mode, see LoginView::props()
                for (const warning of this.legalLinksWarnings) {
                    console.warn("login-legal-links: " + warning);
                }
            },
            mounted() {
                if (this.legalLinks.length > 0) {
                    this.$el.append(this.buildLegalLinks());
                }
            },
            methods: {
                /**
                 * Builds the navigation with one link per entry, still detached
                 * from the document.
                 *
                 * Elements and textContent instead of innerHTML: the labels come
                 * from the configuration or the Panel field, and must never be
                 * read as markup.
                 *
                 * @returns {HTMLElement} The navigation
                 */
                buildLegalLinks() {
                    const navigation = document.createElement("nav");
                    navigation.className = "k-login-legal-links";
                    navigation.setAttribute("aria-label", window.panel.t("kdjfs.login-legal-links.nav"));

                    const list = document.createElement("ul");

                    for (const legalLink of this.legalLinks) {
                        const link = document.createElement("a");
                        link.href = legalLink.url;
                        link.textContent = legalLink.label;

                        if (this.legalLinksNewTab) {
                            link.target = "_blank";
                            link.rel = "noopener";
                        }

                        const item = document.createElement("li");
                        item.append(link);
                        list.append(item);
                    }

                    navigation.append(list);

                    return navigation;
                }
            }
        }
    },
    fields: {
        "login-legal-links": {
            extends: "k-structure-field"
        }
    }
});
