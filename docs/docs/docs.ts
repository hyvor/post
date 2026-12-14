/**
 * Navigation of the Hyvor Post docs (hyvor.com/post/docs).
 *
 * This directory is synced to hyvor/core, which renders the docs.
 * Keep it self-contained: only import from within this directory,
 * `svelte`, and `@hyvor/design`.
 */
import type { NavSectionConfig } from "@hyvor/design/marketing";
import type { Component } from "svelte";
import en from "./locale/en.json";
import fr from "./locale/fr.json";

export const LANGUAGES = ["en", "fr"];

const STRINGS: Record<string, typeof en> = { en, fr };

const PAGES = import.meta.glob<{ default: Component }>("./*/*.md");

// loads a page in the given language, falling back to English if it is not translated yet
async function loadPage(lang: string, file: string): Promise<Component> {
    const loader = PAGES[`./${lang}/${file}.md`] ?? PAGES[`./en/${file}.md`];
    if (!loader) {
        throw new Error(`Page not found: ${file}`);
    }
    return (await loader()).default;
}

export async function getSections(lang: string): Promise<NavSectionConfig[]> {
    const s = STRINGS[lang] ?? en;
    const getComponent = (file: string) => loadPage(lang, file);

    return [
        {
            navs: [
                {
                    type: "page",
                    slug: "",
                    name: s.pages.introduction,
                    description: s.descriptions.introduction,
                    content: await getComponent("Introduction"),
                },
            ],
        },
        {
            name: s.sections.features,
            navs: [
                {
                    type: "page",
                    slug: "form",
                    name: s.pages.signupForm,
                    description: s.descriptions.signupForm,
                    content: await getComponent("SignupForm"),
                },
                {
                    type: "page",
                    slug: "design",
                    name: s.pages.emailDesign,
                    description: s.descriptions.emailDesign,
                    content: await getComponent("EmailDesign"),
                },
                {
                    type: "page",
                    slug: "sending-profiles",
                    name: s.pages.sendingProfiles,
                    description: s.descriptions.sendingProfiles,
                    content: await getComponent("SendingProfiles"),
                },
                {
                    type: "page",
                    slug: "import",
                    name: s.pages.import,
                    description: s.descriptions.import,
                    content: await getComponent("Import"),
                },
            ],
        },
        {
            name: s.sections.developer,
            navs: [
                {
                    type: "page",
                    slug: "api-console",
                    name: s.pages.apiConsole,
                    description: s.descriptions.apiConsole,
                    content: await getComponent("ConsoleApi"),
                },
                {
                    type: "page",
                    slug: "form-api",
                    name: s.pages.formApi,
                    description: s.descriptions.formApi,
                    content: await getComponent("FormApi"),
                },
            ],
        },
    ];
}
