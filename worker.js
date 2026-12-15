
const DIRECTORIES = new Set([
    "/K8m2R",
    "/7nX4q",
    "/b9T3L",
    "/P2w6k",
    "/4jM8z",
    "/v5Q1N",
    "/H3c7Y",
    "/9rA2f",
    "/d6W4S",
    "/Z1g8u"
]);

export default {
    async fetch(request) {
        const url = new URL(request.url);

        const path =
            url.pathname.replace(/\/+$/, "") || "/";

        if (DIRECTORIES.has(path)) {
            url.pathname = "/index.php";
            url.searchParams.set("route", path.slice(1));

            return fetch(new Request(url, request), {
                redirect: "manual"
            });
        }

        return fetch(request);
    }
};
