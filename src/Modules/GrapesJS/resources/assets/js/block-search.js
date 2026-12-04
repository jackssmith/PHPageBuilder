
$(document).on("input", "#block-search input", function () {
    let term = $(this).val().trim().toLowerCase();
    let totalMatches = 0;

    $(".gjs-block-category").each(function () {
        let atLeastOneMatch = false;

        $(this).find(".gjs-block").each(function () {
            let $block = $(this);
            let $label = $block.find(".gjs-block-label");

            // Save original HTML once
            if (!$block.data("original-html")) {
                $block.data("original-html", $label.html());
            }

            let originalHtml = $block.data("original-html");
            let label = $block.text().trim();

            // Empty search: restore original blocks
            if (term === "") {
                $block.removeClass("d-none");
                $label.html(originalHtml);
                atLeastOneMatch = true;
                return;
            }

            // Search matching (case-insensitive)
            if (label.toLowerCase().includes(term)) {
                $block.removeClass("d-none");
                atLeastOneMatch = true;
                totalMatches++;

                // Highlight matching text safely
                let escapedTerm = term.replace(
                    /[.*+?^${}()|[\]\\]/g,
                    "\\$&"
                );

                let regex = new RegExp("(" + escapedTerm + ")", "gi");

                let highlightedHtml = $("<div>")
                    .html(originalHtml);

                highlightedHtml.find("*").addBack().contents()
                    .filter(function () {
                        return this.nodeType === 3;
                    })
                    .each(function () {
                        let text = this.nodeValue;

                        if (regex.test(text)) {
                            regex.lastIndex = 0;

                            let parts = text.split(regex);
                            let fragment = document.createDocumentFragment();

                            parts.forEach(function (part) {
                                if (part.toLowerCase() === term) {
                                    let bold = document.createElement("b");
                                    bold.textContent = part;
                                    fragment.appendChild(bold);
                                } else {
                                    fragment.appendChild(
                                        document.createTextNode(part)
                                    );
                                }
                            });

                            this.parentNode.replaceChild(fragment, this);
                        }

                        regex.lastIndex = 0;
                    });

                $label.html(highlightedHtml.html());

            } else {
                $block.addClass("d-none");
                $label.html(originalHtml);
            }
        });

        // Hide categories without matching blocks
        $(this).toggleClass("d-none", !atLeastOneMatch);
    });

    // No results message
    let $message = $("#block-search-no-results");

    if (term !== "" && totalMatches === 0) {
        if (!$message.length) {
            $message = $('<div>', {
                id: "block-search-no-results",
                class: "text-muted text-center p-3",
                text: "No matching blocks found."
            });

            $("#block-search").after($message);
        }

        $message.removeClass("d-none");
    } else {
        $message.addClass("d-none");
    }
});

// Optional: Clear search button
$(document).on("click", "#block-search-clear", function () {
    $("#block-search input").val("").trigger("input");
});
