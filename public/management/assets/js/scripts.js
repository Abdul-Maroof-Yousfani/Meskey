// function filterationCommon(url, loadmore = false, appenddiv = "filteredData") {
//   renderLoadingTable("#filteredData table", 10);
// }

// renderLoadingTable("#filteredData table", 12);

function getUniversalNumber(options, callback) {
  $.get("/generate-unique-no", options, function (response) {
    callback(response.unique_no);
  });
}

// Global listener to close modals/drawers on Escape key
$(document).on("keydown", function (e) {
  if (e.key === "Escape") {
    // 1. Close standard modal sidebars
    $(".modal-sidebar.open").removeClass("open");
    $(".modal-sidebar .modal-tab-content").html(""); // Remove form content
    $("body").removeClass("drawer-opened");

    // 2. Close settings/other modals if they are visible
    $("#settinsgs, #modal2, #deletemodal").addClass("d-none").hide();
    $("#settinsgs .modal-body, #modal2 .modal-body").html(""); // Clear modals

    // 3. Close "clean" sidebar drawers
    $(".clean-sidebar-drawer").each(function () {
      const $drawer = $(this);
      const drawerWidth = $drawer.css("width");
      $drawer.css("right", `-${drawerWidth}`);
      setTimeout(() => {
        $drawer.remove();
        if (
          $(".clean-sidebar-drawer").length === 0 &&
          !$(".modal-sidebar.open").length
        ) {
          $("body").removeClass("drawer-opened");
        }
      }, 350);
    });
  }
});

// Upper cross button click handler (reloads page if reload parameter was set to true)
$(document).on(
  "click",
  "#modal-sidebar .modal-sidebar-close.top-wala, #modal-sidebar .top-wala",
  function () {
    var shouldReload =
      $("#modal-sidebar").data("reload") === true ||
      $("#modal-sidebar").attr("data-reload") === "true";

    if (shouldReload) {
      $("#modal-sidebar").data("reload", false).attr("data-reload", "false");
      window.location.reload();
    }
  },
);

// Clear content when clicking the close button
$(document).on("click", ".modal-sidebar-close", function () {
  $(".modal-sidebar .modal-tab-content").html("");
  if (
    !$("#modal-sidebar").data("reload") &&
    $("#modal-sidebar").attr("data-reload") !== "true"
  ) {
    $("#modal-sidebar").data("reload", false).attr("data-reload", "false");
  }
});

function filterationCommonoldat12Dec2025(
  url,
  loadmore = false,
  appenddiv = "filteredData",
) {
  renderLoadingTable("#filteredData table", 10);

  var url = url;
  var loadmore = loadmore;
  var appenddiv = appenddiv;

  // Initialize Daterangepicker
  initializeDaterangepicker();

  $.ajaxSetup({
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
  });

  // Debounce function to optimize input change handling
  function debounce(func, delay) {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => func.apply(this, args), delay);
    };
  }

  $('input[name="daterange"]').daterangepicker(
    {
      opens: "left",
      // autoUpdateInput: false,
      locale: {
        cancelLabel: "Clear",
      },
    },
    function (start, end, label) {
      console.log(
        "A new date selection was made: " +
        start.format("YYYY-MM-DD") +
        "  -  " +
        start +
        " to " +
        end.format("YYYY-MM-DD"),
      );
      $("[name='daterange']").val(
        `${start.format("MM/DD/YYYY")} - ${end.format("MM/DD/YYYY")}`,
      );

      renderLoadingTable("#filteredData table", 12);
      var formData = $("#filterForm").serialize();

      updateUrlParams(formData);
      fetch_data(formData);
    },
  );

  // Handle form input changes
  $("#filterForm input, #filterForm select")
    .off("change keyup")
    .on(
      "change keyup",
      debounce(function (event) {
        var $this = $(this);

        // If the input has the class 'only-keypress', skip change event
        if ($this.attr("type") === "text" && event.type !== "keyup") {
          return;
        }

        renderLoadingTable("#filteredData table", 12);
        var formData = $("#filterForm").serialize();
        updateUrlParams(formData);
        fetch_data(formData);
      }, 300),
    );

  // Handle pagination
  $(document).on("click", "#paginationLinks a", function (e) {
    renderLoadingTable("#filteredData table", 12);
    e.preventDefault();
    var page = $(this).attr("href").split("page=")[1];
    var formData = $("#filterForm").serialize() + "&page=" + page;
    updateUrlParams(formData);
    fetch_data(formData);
  });
  $(document).on("change", "#per_page ", function (e) {
    renderLoadingTable("#filteredData table", 12);
    e.preventDefault();
    var page = $(this).val();
    var formData = $("#filterForm").serialize() + "&per_page=" + page;
    updateUrlParams(formData);
    fetch_data(formData);
  });

  // Fetch data with AJAX
  function fetch_data(formData) {
    $.ajax({
      url: url,
      type: "POST",
      data: formData,
      success: function (data) {
        $("#" + appenddiv).html(data);
        $(".selectWithoutAjax").select2();
        // Reinitialize Daterangepicker after AJAX content is loaded
        initializeDaterangepicker();
      },
      error: function (xhr, status, error) {
        console.error(error);
        handleAjaxError(xhr, status, error);

        // Swal.fire({
        //   icon: "error",
        //   title: "Error",
        //   text: "Something went wrong: " + xhr.status + " " + error,
        //   confirmButtonColor: "#3085d6",
        // });
      },
    });
  }

  // // Update URL parameters
  // function updateUrlParams(formData) {
  //   const urlParams = new URLSearchParams(formData);
  //   const newUrl = `${window.location.pathname}?${urlParams.toString()}`;
  //   window.history.pushState(null, "", newUrl);
  // }

  // Update URL parameters without duplicates
  function updateUrlParamsbk(formData) {
    const urlParams = new URLSearchParams(window.location.search);
    const newParams = new URLSearchParams(formData); // Serialized data

    // Merge newParams into urlParams
    for (const [key, value] of newParams) {
      if (value) {
        urlParams.set(key, value);
      } else {
        urlParams.delete(key);
      }
    }

    const newUrl = `${window.location.pathname}?${urlParams.toString()}`;
    window.history.pushState(null, "", newUrl);
  }

  function updateUrlParams(formData) {
    const urlParams = new URLSearchParams(window.location.search);
    const newParams = new URLSearchParams(formData);

    for (const [key, value] of newParams) {
      urlParams.delete(key);
    }
    // Handle array parameters like commodity_id[]
    for (const [key, value] of newParams) {
      if (key.endsWith("[]")) {
        if (value) {
          // Add new value to array parameter
          urlParams.append(key, value);
        }
      } else {
        if (value) {
          urlParams.set(key, value);
        } else {
          urlParams.delete(key);
        }
      }
    }

    const newUrl = `${window.location.pathname}?${urlParams.toString()}`;
    window.history.pushState(null, "", newUrl);
  }

  // // Load filter values from URL on page load
  // function loadFiltersFromUrl() {
  //   const urlParams = new URLSearchParams(window.location.search);
  //   urlParams.forEach((value, key) => {
  //     const $field = $(`[name="${key}"]`);
  //     if ($field.length) {
  //       if ($field.is(":checkbox")) {
  //         $field.prop("checked", value === "true");
  //       } else if ($field.is(":radio")) {
  //         $field.filter(`[value="${value}"]`).prop("checked", true);
  //       } else {
  //         $field.val(value).trigger("change");
  //       }
  //     }
  //   });
  // }

  // Initialize filters on page load
  // loadFiltersFromUrl();
  fetch_data($("#filterForm").serialize());

  // Initialize Daterangepicker
  function initializeDaterangepicker() {
    try {
      if ($("#date_range").length) {
        var currentDate = moment().add(1, "days");
        var startDate = moment().subtract(28, "days");

        $("#date_range").daterangepicker({
          startDate: startDate,
          endDate: currentDate,
          autoUpdateInput: false,
          locale: {
            cancelLabel: "Clear Date & All",
          },
        });

        $("#date_range").val(
          startDate.format("YYYY-MM-DD") +
          " - " +
          currentDate.format("YYYY-MM-DD"),
        );

        $("#date_range").on("apply.daterangepicker", function (ev, picker) {
          $(this).val(
            picker.startDate.format("YYYY-MM-DD") +
            " - " +
            picker.endDate.format("YYYY-MM-DD"),
          );
          var formData = $("#filterForm").serialize();
          updateUrlParams(formData);
          fetch_data(formData);
        });

        $("#date_range").on("cancel.daterangepicker", function (ev, picker) {
          $(this).val("");
          var formData = $("#filterForm").serialize();
          updateUrlParams(formData);
          fetch_data(formData);
        });
      }






      // 👇 YE NAYA CODE ADD KARO - date_range2 ke liye
      if ($("#date_range2").length) {
        var existingValue2 = $("#date_range2").val();
        var startDate2 = moment().subtract(28, "days");
        var endDate2 = moment();

        if (existingValue2 && existingValue2.includes(" - ")) {
          var dates2 = existingValue2.split(" - ");
          startDate2 = moment(dates2[0], "YYYY-MM-DD");
          endDate2 = moment(dates2[1], "YYYY-MM-DD");
        }

        $("#date_range2").daterangepicker({
          startDate: startDate2,
          endDate: endDate2,
          autoUpdateInput: false,
          locale: {
            format: "YYYY-MM-DD",
            cancelLabel: "Clear",
          },
        });

        if (!existingValue2) {
          $("#date_range2").val(
            startDate2.format("YYYY-MM-DD") +
            " - " +
            endDate2.format("YYYY-MM-DD"),
          );
        }

        $("#date_range2").on("apply.daterangepicker", function (ev, picker) {
          $(this).val(
            picker.startDate.format("YYYY-MM-DD") +
            " - " +
            picker.endDate.format("YYYY-MM-DD"),
          );
          var formData = $("#" + formId).serialize();
          updateUrlParams(formData);
          fetch_data(formData);
        });

        $("#date_range2").on("cancel.daterangepicker", function (ev, picker) {
          $(this).val("");
          var formData = $("#" + formId).serialize();
          updateUrlParams(formData);
          fetch_data(formData);
        });
      }

    } catch (error) {
      console.error(error);
      Swal.fire({
        icon: "error",
        title: "Initialization Error",
        text:
          "An error occurred while initializing the date range picker: " +
          error.message,
        confirmButtonColor: "#3085d6",
      });
    }
  }
}

function attachQueryParams() {
  let queryString = window.location.search;

  document.querySelectorAll(".action-link").forEach(function (link) {
    let url = new URL(link.href);

    let params = new URLSearchParams(window.location.search);

    params.forEach((value, key) => {
      url.searchParams.append(key, value);
    });

    link.href = url.toString();
  });
}

function filterationCommon(
  url,
  loadmore = false,
  appenddiv = "filteredData",
  formId = "filterForm",
) {
  // Get the container element
  var $container = $("#" + appenddiv);

  // Fallback to filteredData if specified container doesn't exist
  if ($container.length === 0) {
    console.warn(
      `Container with ID "${appenddiv}" not found. Falling back to "filteredData".`,
    );
    appenddiv = "filteredData";
    $container = $("#" + appenddiv);

    // If still not found, try to find common container alternatives
    if ($container.length === 0) {
      $container = $(
        "[data-filter-container], .filtered-data, .data-container, .ajax-content",
      ).first();
      if ($container.length > 0) {
        appenddiv = $container.attr("id") || "filteredData";
        console.warn(
          `Using container with ID "${appenddiv}" for filtered data.`,
        );
      } else {
        console.error("No suitable container found for filtered data!");
        return;
      }
    }
  }

  // Start with loading state if container exists
  if ($container.length) {
    console.log($container);
    renderLoadingTable(
      $container.find("table") || $container,
      $container.find("tr").length || 10,
    );
  }

  var url = url;
  var loadmore = loadmore;
  var appenddiv = appenddiv;
  var formId = formId;

  // Get the form element
  var $form = $("#" + formId);

  // Fallback to filterForm if specified form doesn't exist
  if ($form.length === 0) {
    console.warn(
      `Form with ID "${formId}" not found. Falling back to "filterForm".`,
    );
    formId = "filterForm";
    $form = $("#" + formId);

    // If still not found, try to find any form with filter classes or attributes
    if ($form.length === 0) {
      $form = $(
        "form[data-filter-form], .filter-form, form:has([name^='filter'])",
      ).first();
      if ($form.length > 0) {
        formId = $form.attr("id") || "filterForm";
        console.warn(`Using form with ID "${formId}" for filtering.`);
      } else {
        console.error("No suitable form found for filtering!");
        return;
      }
    }
  }

  // Initialize Daterangepicker
  initializeDaterangepicker();

  $.ajaxSetup({
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
  });

  // Debounce function to optimize input change handling
  function debounce(func, delay) {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => func.apply(this, args), delay);
    };
  }

  $('input[name="daterange"]').daterangepicker(
    {
      opens: "left",
      autoUpdateInput: false,
      locale: {
        cancelLabel: "Clear",
      },
    },
    function (start, end, label) {
      // console.log(
      //   "A new date selection was made: " +
      //   start.format("YYYY-MM-DD") +
      //   "  -  " +
      //   start +
      //   " to " +
      //   end.format("YYYY-MM-DD")
      // );
      $("[name='daterange']").val(
        `${start.format("MM/DD/YYYY")} - ${end.format("MM/DD/YYYY")}`,
      );

      renderLoadingTable("#filteredData table", 12);
      $("#filterForm").find('input[name="page"]').val(1);
      var formData = $("#filterForm").serialize();

      updateUrlParams(formData);
      fetch_data(formData);
    },
  );

  $('input[name="daterange"]').on(
    "cancel.daterangepicker",
    function (ev, picker) {
      ev.preventDefault();

      $(this).val("");

      picker.setStartDate(moment());
      picker.setEndDate(moment());

      picker.show();
    },
  );






  // 👇 YE NAYA CODE ADD KARO - daterange2 ke liye
  $('input[name="daterange2"]').daterangepicker(
    {
      opens: "left",
      autoUpdateInput: false,
      locale: {
        cancelLabel: "Clear",
      },
    },
    function (start, end, label) {
      $("[name='daterange2']").val(
        `${start.format("MM/DD/YYYY")} - ${end.format("MM/DD/YYYY")}`,
      );

      renderLoadingTable("#filteredData table", 12);
      $("#" + formId).find('input[name="page"]').val(1);
      var formData = $("#" + formId).serialize();

      updateUrlParams(formData);
      fetch_data(formData);
    },
  );

  $('input[name="daterange2"]').on(
    "cancel.daterangepicker",
    function (ev, picker) {
      ev.preventDefault();
      $(this).val("");
      picker.setStartDate(moment());
      picker.setEndDate(moment());
      picker.show();

      renderLoadingTable("#filteredData table", 12);
      $("#" + formId).find('input[name="page"]').val(1);
      var formData = $("#" + formId).serialize();

      updateUrlParams(formData);
      fetch_data(formData);
    },
  );
  // Handle form input changes
  var $filterFields = $("#" + formId + " input, #" + formId + " select");

  // har field ki pichli value yaad rakho (Tab / Shift / arrow / Enter jaisi keys par
  // value nahi badalti, phir bhi keyup aata tha aur list bar bar reload hoti thi)
  $filterFields.each(function () {
    $(this).data("fcLastVal", $(this).val());
  });

  $filterFields
    .off("change keyup")
    .on(
      "change keyup",
      debounce(function (event) {
        var $this = $(this);

        // If the input has the class 'only-keypress', skip change event
        if ($this.attr("type") === "text" && event.type !== "keyup") {
          return;
        }

        // keyup par value same hai (koi key dabi lekin text nahi badla) -> request mat bhejo
        var currentVal = $this.val();
        if (event.type === "keyup" && $this.data("fcLastVal") === currentVal) {
          return;
        }
        $this.data("fcLastVal", currentVal);

        if ($("#" + appenddiv).length) {
          renderLoadingTable(
            $("#" + appenddiv).find("table") || $("#" + appenddiv),
            12,
          );
        }
        // A new filter or search starts again from page 1;
        // the old page number may not exist in the new result
        if ($this.attr("name") !== "page") {
          $("#" + formId).find('input[name="page"]').val(1);
        }
        var formData = $("#" + formId).serialize();
        updateUrlParams(formData);
        fetch_data(formData);
      }, 300),
    );

  // Handle pagination
  $(document)
    .off("click", "#paginationLinks a")
    .on("click", "#paginationLinks a", function (e) {
      if ($("#" + appenddiv).length) {
        renderLoadingTable(
          $("#" + appenddiv).find("table") || $("#" + appenddiv),
          12,
        );
      }
      e.preventDefault();
      var href = $(this).attr("href");
      if (!href || href === "#" || href.indexOf("javascript") === 0) {
        return;
      }

      var page = 1;
      if (href.indexOf("page=") !== -1) {
        page = href.split("page=")[1].split("&")[0];
      } else {
        try {
          var urlObj = new URL(href, window.location.origin);
          page = urlObj.searchParams.get("page") || 1;
        } catch (err) {
          page = 1;
        }
      }

      var $targetForm = $("#" + formId).length ? $("#" + formId) : $form;
      var $pageInput = $targetForm.find('input[name="page"]');
      if ($pageInput.length) {
        $pageInput.val(page);
      } else {
        $targetForm.append('<input type="hidden" name="page" value="' + page + '">');
      }
      $('input[name="page"]').val(page);

      var formData = $targetForm.serialize();
      if (formData.indexOf("page=") === -1) {
        formData += "&page=" + page;
      }

      updateUrlParams(formData);
      fetch_data(formData);
    });

  $(document)
    .off("change", "#per_page")
    .on("change", "#per_page", function (e) {
      if ($("#" + appenddiv).length) {
        renderLoadingTable(
          $("#" + appenddiv).find("table") || $("#" + appenddiv),
          12,
        );
      }
      e.preventDefault();
      var perPage = $(this).val();

      // Store selected per page value in per_page input
      var $targetForm = $("#" + formId).length ? $("#" + formId) : $form;
      var $perPageInput = $targetForm.find('input[name="per_page"]');
      if ($perPageInput.length) {
        $perPageInput.val(perPage);
      } else {
        $targetForm.append('<input type="hidden" name="per_page" value="' + perPage + '">');
      }
      $('input[name="per_page"]').val(perPage);

      // Reset page to 1 when per_page changes
      var $pageInput = $targetForm.find('input[name="page"]');
      if ($pageInput.length) {
        $pageInput.val(1);
      }
      $('input[name="page"]').val(1);

      var formData = $targetForm.serialize();
      if (formData.indexOf("per_page=") === -1) {
        formData += "&per_page=" + perPage;
      }

      updateUrlParams(formData);
      fetch_data(formData);
    });

  // Fetch data with AJAX
  function fetch_data(formData) {
    $.ajax({
      url: url,
      type: "POST",
      data: formData,
      success: function (data) {
        // Update the container with the new data
        $("#" + `${appenddiv}`).html(data);
        $(".selectWithoutAjax").select2();

        // Reinitialize Daterangepicker after AJAX content is loaded
        initializeDaterangepicker();

        attachQueryParams(); // 🔥 important
      },
      error: function (xhr, status, error) {
        console.error(error);
        handleAjaxError(xhr, status, error);

        // Swal.fire({
        //   icon: "error",
        //   title: "Error",
        //   text: "Something went wrong: " + xhr.status + " " + error,
        //   confirmButtonColor: "#3085d6",
        // });
      },
    });
  }

  function updateUrlParams(formData) {
    const urlParams = new URLSearchParams(window.location.search);
    const newParams = new URLSearchParams(formData);

    // Collect base names of all fields present in the filter form
    const formFieldBaseNames = new Set();
    $form.find("[name]").each(function () {
      const name = $(this).attr("name");
      if (name && name !== "generatebtn" && name !== "_token") {
        formFieldBaseNames.add(name);
        formFieldBaseNames.add(name.replace(/\[\]$/, ""));
      }
    });

    // Remove any parameter in urlParams that belongs to this form
    const keysToDelete = [];
    for (const key of urlParams.keys()) {
      const baseKey = key.replace(/\[\d*\]$/, "");
      if (formFieldBaseNames.has(key) || formFieldBaseNames.has(baseKey)) {
        keysToDelete.push(key);
      }
    }
    keysToDelete.forEach(function (key) {
      urlParams.delete(key);
    });

    for (const [key] of newParams) {
      if (key !== "generatebtn" && key !== "_token") {
        urlParams.delete(key);
      }
    }

    // Handle array parameters like commodity_id[]
    for (const [key, value] of newParams) {
      if (key === "generatebtn" || key === "_token") {
        continue;
      }
      if (value !== null && value !== undefined && value.toString().trim() !== "") {
        if (key.endsWith("[]")) {
          // Add new value to array parameter
          urlParams.append(key, value);
        } else {
          urlParams.set(key, value);
        }
      }
    }

    const queryString = urlParams.toString();
    const newUrl = queryString
      ? `${window.location.pathname}?${queryString}`
      : window.location.pathname;
    window.history.pushState(null, "", newUrl);
  }

  // Initialize filters on page load
  fetch_data($("#" + formId).serialize());

  // Initialize Daterangepicker
  function initializeDaterangepicker() {
    try {
      if ($("#date_range").length) {
        var existingValue = $("#date_range").val();
        var startDate = moment().subtract(28, "days");
        var endDate = moment();

        if (existingValue && existingValue.includes(" - ")) {
          var dates = existingValue.split(" - ");
          startDate = moment(dates[0], "YYYY-MM-DD");
          endDate = moment(dates[1], "YYYY-MM-DD");
        }

        $("#date_range").daterangepicker({
          startDate: startDate,
          endDate: endDate,
          autoUpdateInput: false,
          locale: {
            format: "YYYY-MM-DD",
            cancelLabel: "Clear",
          },
        });

        if (!existingValue) {
          $("#date_range").val(
            startDate.format("YYYY-MM-DD") +
            " - " +
            endDate.format("YYYY-MM-DD"),
          );
        }

        $("#date_range").on("apply.daterangepicker", function (ev, picker) {
          $(this).val(
            picker.startDate.format("YYYY-MM-DD") +
            " - " +
            picker.endDate.format("YYYY-MM-DD"),
          );
          var formData = $("#" + formId).serialize();
          updateUrlParams(formData);
          fetch_data(formData);
        });

        $("#date_range").on("cancel.daterangepicker", function (ev, picker) {
          $(this).val("");
          var formData = $("#" + formId).serialize();
          updateUrlParams(formData);
          fetch_data(formData);
        });
      }
    } catch (error) {
      console.error("Daterangepicker initialization error:", error);
    }
  }
}

if (!SUBMISSION_ON_ENTER) {
  $(document).on("keypress", "#ajaxSubmit input", function (e) {
    if (e.which === 13) {
      e.preventDefault();
      return false;
    }
  });
}

// Prints a page from a hidden iframe; a new tab after an AJAX call would be stopped by the popup blocker.
// The page opens the print dialog itself.
function printFromUrl(url) {
  $("#printFrame").remove();
  $("<iframe>", { id: "printFrame", src: url })
    .css({ position: "fixed", right: 0, bottom: 0, width: 0, height: 0, border: 0 })
    .appendTo("body");
}

$(document).on("submit", "#ajaxSubmit", function (e) {
  var formhunyr = $(this);

  e.preventDefault(); // Avoid executing the actual submit of the form.

  // Clear previous errors and success messages
  $(".print-error-msg").find("ul").html("");
  $(".alert-success").find("ul").html("");

  var form = $(this);
  var actionUrl = form.attr("action");

  var formData = new FormData(form[0]);

  // Find which submit button was actually clicked
  var clickedSubmit = $(document.activeElement);
  if (clickedSubmit.is('input[type="submit"], button[type="submit"]')) {
    var submitName = clickedSubmit.attr("name");
    var submitValue = clickedSubmit.val() || clickedSubmit.text() || "";

    if (submitName) {
      formData.append(submitName, submitValue);
    }
  }

  // Process 'notes' field if value is '1'
  var notesValue = formData.get("notes");
  if (notesValue == 1) {
    var editorElement = document.querySelector(".ql-editor");
    var textContent = editorElement.innerHTML;
    formData.append("notes", textContent);
  }

  // Remove any previous error styling and messages
  $(".error-message").remove();
  $(".is-invalid").removeClass("is-invalid");

  // Display SweetAlert loader
  Swal.fire({
    title: "Processing",
    text: "Please wait...",
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });

  // AJAX request
  $.ajax({
    type: "POST",
    url: actionUrl,
    data: formData,
    processData: false,
    contentType: false,

    success: function (data) {
      Swal.close();

      if (data.catchError) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: data.catchError,
          confirmButtonColor: "#D95000",
        });
      } else if ($.isEmptyObject(data.error)) {
        Swal.fire({
          icon: "success",
          title: "Success",
          text: data.success,
          confirmButtonColor: "#3085d6",
        }).then((result) => {
          // if (result.isConfirmed) {
          if (form.data("reset") === true) {
            form[0].reset();
          }

          var url = form.find("#url").val();
          var listRefresh = form.find("#listRefresh");
          // var listRefresh = form.find("#listRefresh").val();
          var ajaxLoadFlag = form.find("#ajaxLoadFlag").val();
          var $modal = $(formhunyr).parents(".modal-sidebar");
          $modal.removeClass("open");
          $modal.find(".modal-tab-content").html(""); // Empty content
          $(".main-content").css("cursor", "auto");

          var afterAjaxElement = form.find("#afterAjax");
          if (afterAjaxElement.length > 0) {
            var variableName = afterAjaxElement.data("variable");

            if (
              data.data &&
              data.data[variableName] &&
              data.data[variableName].id
            ) {
              var originalOnClick = afterAjaxElement.attr("onclick");
              var routeMatch = originalOnClick.match(/'([^']+)'/);

              if (routeMatch && routeMatch[1]) {
                var originalRoute = routeMatch[1];
                var newId = data.data[variableName].id;

                var newRoute = originalRoute.replace(
                  /\/(\d+)(\/edit)?$/,
                  "/" + newId + "$2",
                );

                if (newRoute !== originalRoute) {
                  var newOnClick = originalOnClick.replace(
                    originalRoute,
                    newRoute,
                  );
                  afterAjaxElement.attr("onclick", newOnClick);
                  afterAjaxElement.trigger("click");
                } else {
                  console.error(
                    "Route replacement failed - routes are identical",
                  );
                }
              }
            }
          }

          if (url) {
            window.location.href = url;
          }
          // if (listRefresh) {
          //   filterationCommon(listRefresh);
          //   $(formhunyr).parents(".model").slideUp();
          // }

          if (listRefresh.length > 0 && listRefresh.val()) {
            // Get all configuration from data-attributes
            var refreshUrl = listRefresh.val();
            console.log(refreshUrl);
            var appenddiv = listRefresh.data("appenddiv") || "filteredData";
            var formId = listRefresh.data("formid") || "filterForm";
            var loadmore = listRefresh.data("loadmore") || false;

            // Button wala filter (form[data-filter-apply]) -> usi ka runner, warna filterationCommon
            // (filterationCommon dobara chale to change par auto-filter wapas lag jata hai)
            var $filterFormRef = $("#" + formId);
            if ($filterFormRef.is("[data-filter-apply]") && window.filterRunners &&
              typeof window.filterRunners[formId] === "function") {
              window.filterRunners[formId](true);
            } else {
              // Call filterationCommon with all parameters
              filterationCommon(refreshUrl, loadmore, appenddiv, formId);
            }
            $(formhunyr).parents(".model").slideUp();
          }

          if (ajaxLoadFlag == 1) {
            getAjaxDataOnEditColumns();
          }

          if (data && data.print_url) {
            printFromUrl(data.print_url);
          }

          if (data && data.redirect) {
            window.location.href = data.redirect;
          }
          $("body").removeClass("drawer-opened");
          // }
        });
      } else {
        printErrorMsg(data.error);
      }
    },

    error: function (xhr, status, error) {
      Swal.close();

      if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
        let errors = xhr.responseJSON.errors;
        // Each error as a list item
        let message = '<ul class="swal-error-list">';

        for (let field in errors) {
          errors[field].forEach(function (msg) {
            message += "<li>" + $("<div>").text(msg).html() + "</li>";
          });
        }
        message += "</ul>";

        Swal.fire({
          title: "Validation Error",
          html: message,
          icon: "warning",
          confirmButtonText: "OK, I'll fix it",
          customClass: { popup: "swal-validation" },
        });

        printErrorMsg(errors);
      } else if (xhr.responseJSON && xhr.responseJSON.message) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: xhr.responseJSON.message,
          confirmButtonColor: "#D95000",
        });
      } else {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: xhr.responseText || "Something went wrong. Please try again.",
          confirmButtonColor: "#D95000",
        });
      }
    },
  });
});

$(document).on("submit", "#ajaxSubmit2", function (e) {
  var formhunyr = $(this);

  e.preventDefault(); // Avoid executing the actual submit of the form.

  // Clear previous errors and success messages
  $(".print-error-msg").find("ul").html("");
  $(".alert-success").find("ul").html("");

  var form = $(this);
  var actionUrl = form.attr("action");

  var formData = new FormData(form[0]);

  // Find which submit button was actually clicked
  var clickedSubmit = $(document.activeElement);
  if (clickedSubmit.is('input[type="submit"], button[type="submit"]')) {
    var submitName = clickedSubmit.attr("name");
    var submitValue = clickedSubmit.val() || clickedSubmit.text() || "";

    if (submitName) {
      formData.append(submitName, submitValue);
    }
  }

  // Process 'notes' field if value is '1'
  var notesValue = formData.get("notes");
  if (notesValue == 1) {
    var editorElement = document.querySelector(".ql-editor");
    var textContent = editorElement.innerHTML;
    formData.append("notes", textContent);
  }

  // Remove any previous error styling and messages
  $(".error-message").remove();
  $(".is-invalid").removeClass("is-invalid");

  // Display SweetAlert loader
  Swal.fire({
    title: "Processing",
    text: "Please wait...",
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });

  // AJAX request
  $.ajax({
    type: "POST",
    url: actionUrl,
    data: formData,
    processData: false,
    contentType: false,

    success: function (data) {
      Swal.close();

      if (data.catchError) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: data.catchError,
          confirmButtonColor: "#D95000",
        });
      } else if ($.isEmptyObject(data.error)) {
        Swal.fire({
          icon: "success",
          title: "Success",
          text: data.success,
          confirmButtonColor: "#3085d6",
        }).then((result) => {
          // if (result.isConfirmed) {
          if (form.data("reset") === true) {
            form[0].reset();
          }

          var url = form.find("#url").val();
          var listRefresh = form.find("#listRefresh").val();
          var ajaxLoadFlag = form.find("#ajaxLoadFlag").val();
          var $modal = $(formhunyr).parents(".modal-sidebar");
          $modal.removeClass("open");
          $modal.find(".modal-tab-content").html(""); // Empty content
          $(".main-content").css("cursor", "auto");

          var afterAjaxElement = form.find("#afterAjax");
          if (afterAjaxElement.length > 0) {
            var variableName = afterAjaxElement.data("variable");

            if (
              data.data &&
              data.data[variableName] &&
              data.data[variableName].id
            ) {
              var originalOnClick = afterAjaxElement.attr("onclick");
              var routeMatch = originalOnClick.match(/'([^']+)'/);

              if (routeMatch && routeMatch[1]) {
                var originalRoute = routeMatch[1];
                var newId = data.data[variableName].id;

                var newRoute = originalRoute.replace(
                  /\/(\d+)(\/edit)?$/,
                  "/" + newId + "$2",
                );

                if (newRoute !== originalRoute) {
                  var newOnClick = originalOnClick.replace(
                    originalRoute,
                    newRoute,
                  );
                  afterAjaxElement.attr("onclick", newOnClick);
                  afterAjaxElement.trigger("click");
                } else {
                  console.error(
                    "Route replacement failed - routes are identical",
                  );
                }
              }
            }
          }

          if (url) {
            window.location.href = url;
          }
          if (listRefresh) {
            filterationCommon(listRefresh);
            // filterationCommon(listRefresh, false, 'productionInputsFilterForm', 'productionInputsTable');
            // filterationCommon(listRefresh, false, 'productionOutputsTable', 'productionOutputsFilterForm');
            // filterationCommon(listRefresh, false, 'productionSlotsFilterForm', 'productionSlotsTable');
            $(formhunyr).parents(".model").slideUp();
          }
          if (ajaxLoadFlag == 1) {
            getAjaxDataOnEditColumns();
          }
          // }
        });
      } else {
        printErrorMsg(data.error);
      }
    },

    error: function (xhr, status, error) {
      Swal.close();

      if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
        let errors = xhr.responseJSON.errors;
        // Each error as a list item
        let message = '<ul class="swal-error-list">';

        for (let field in errors) {
          errors[field].forEach(function (msg) {
            message += "<li>" + $("<div>").text(msg).html() + "</li>";
          });
        }
        message += "</ul>";

        Swal.fire({
          title: "Validation Error",
          html: message,
          icon: "warning",
          confirmButtonText: "OK, I'll fix it",
          customClass: { popup: "swal-validation" },
        });

        printErrorMsg(errors);
      } else if (xhr.responseJSON && xhr.responseJSON.message) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: xhr.responseJSON.message,
          confirmButtonColor: "#D95000",
        });
      } else {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: xhr.responseText || "Something went wrong. Please try again.",
          confirmButtonColor: "#D95000",
        });
      }
    },
  });
});

function validateSlabInput(input) {
  const maxRange = parseFloat(input.dataset.maxRange) || 100;
  const isPercentage = input.dataset.isPercentage;
  const value = parseFloat(input.value) || 0;

  input.classList.remove("warning", "danger");

  if (value > maxRange && value <= 100) {
    input.classList.add("warning");
  } else if (value > 100) {
    if (isPercentage) {
      input.value = 100;
    }
    input.classList.add("warning");
    // input.classList.add("danger");
  }
}

function validateDropdown(dropdown) {
  const defaultValue = dropdown.dataset.defaultValue;
  const currentValue = dropdown.value;

  dropdown.classList.remove("warning", "danger");

  if (currentValue !== defaultValue) {
    dropdown.classList.add("warning");
  }
}

function validateInput(input) {
  const defaultValue = input.dataset.defaultValue || "";
  const currentValue = input.value.trim();
  input.classList.remove("warning", "danger");
  if (currentValue !== defaultValue) {
    input.classList.add("warning");
  }
}

function printErrorMsg(errors) {
  // Clear previous errors
  $(".print-error-msg").find("ul").html("");
  $(".print-error-msg").css("display", "block");
  $(".is-invalid").removeClass("is-invalid");
  $(".error-message").remove();

  // Process each error
  $.each(errors, function (key, messages) {
    // Check if this is an array field error (contains a dot and a number)
    if (key.match(/^(.+)\.(\d+)$/)) {
      // Extract the base field name and index
      var matches = key.match(/^(.+)\.(\d+)$/);
      var fieldName = matches[1];
      var index = parseInt(matches[2]);

      // Find the corresponding field in the form
      // For array fields, we need to find the field at the specific index
      var field = $("[name='" + fieldName + "[]']").eq(index);

      if (field.length) {
        field.addClass("is-invalid");

        // Add error message after the field
        if (field.hasClass("select2")) {
          field
            .parent()
            .find(".select2-container")
            .after(
              '<div class="error-message text-danger">' +
              messages[0] +
              "</div>",
            );
        } else {
          field
            .parents(".form-group")
            .append(
              '<div class="error-message text-danger">' +
              messages[0] +
              "</div>",
            );
        }
      }

      // Also add to the error message list
      $(".print-error-msg")
        .find("ul")
        .append("<li>" + messages[0] + "</li>");
    } else {
      // Regular or nested field (e.g. packing_items.0.no_of_bags -> packing_items[0][no_of_bags])
      var bracketKey = key.replace(/\.([^.]+)/g, "[$1]");
      var fields = $("[name='" + key + "'], [name='" + bracketKey + "']");

      fields.each(function () {
        var field = $(this);
        field.addClass("is-invalid");

        if (field.hasClass("select2")) {
          field
            .parent()
            .find(".select2-container")
            .after(
              '<div class="error-message text-danger">' +
              messages[0] +
              "</div>",
            );
        } else {
          field
            .parents(".form-group")
            .append(
              '<div class="error-message text-danger">' +
              messages[0] +
              "</div>",
            );
        }
      });

      // Add to the error message list
      $(".print-error-msg")
        .find("ul")
        .append("<li>" + messages[0] + "</li>");
    }
  });
}
function openImageModal(
  imageUrls,
  title = "Image Viewer",
  drawerWidth = "50%",
) {
  $("#modal-sidebar .modal-title").html(title);
  $("#modal-sidebar").css("width", drawerWidth).css("right", `-${drawerWidth}`);

  $("#modal-sidebar .modal-tab-content").html(`
    <div class="image-viewer-container" style="height: 100%; overflow-y: auto;">
      <div class="image-loader text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="sr-only">Loading...</span>
        </div>
        <p class="mt-2">Loading images...</p>
      </div>
    </div>
  `);

  $("#modal-sidebar").addClass("open");
  $("body").addClass("drawer-opened");

  const images = Array.isArray(imageUrls) ? imageUrls : [imageUrls];
  const container = $("#modal-sidebar .image-viewer-container");
  let loadedImages = 0;

  images.forEach((imageUrl, index) => {
    const img = new Image();
    img.onload = function () {
      loadedImages++;

      const imageElement = $(`
        <div class="image-wrapper mb-4" style="text-align: center;">
          <img src="${imageUrl}" class="img-fluid" style="max-height: 70vh; max-width: 100%;">
          ${images.length > 1
          ? `<div class="image-counter mt-2">Image ${index + 1} of ${images.length
          }</div>`
          : ""
        }
          <div class="image-actions mt-2">
            <button class="btn btn-sm btn-primary zoom-in" data-image="${imageUrl}">
              <i class="ft-plus"></i> Zoom In
            </button>
            <button class="btn btn-sm btn-primary zoom-out" data-image="${imageUrl}">
              <i class="ft-minus"></i> Zoom Out
            </button>
            <button class="btn btn-sm btn-primary zoom-reset" data-image="${imageUrl}">
              <i class="ft-refresh-cw"></i> Reset
            </button>
          </div>
        </div>
      `);

      container.find(".image-loader").before(imageElement);

      if (loadedImages === images.length) {
        container.find(".image-loader").remove();
      }
    };

    img.onerror = function () {
      loadedImages++;
      container.find(".image-loader").before(`
        <div class="alert alert-danger">
          Failed to load image: ${imageUrl}
        </div>
      `);

      if (loadedImages === images.length) {
        container.find(".image-loader").remove();
      }
    };

    img.src = imageUrl;
  });

  $(document).on("click", ".zoom-in", function () {
    const img = $(this).closest(".image-wrapper").find("img");
    const currentWidth = img.width();
    img.css("width", currentWidth * 1.2);
  });

  $(document).on("click", ".zoom-out", function () {
    const img = $(this).closest(".image-wrapper").find("img");
    const currentWidth = img.width();
    img.css("width", currentWidth * 0.8);
  });

  $(document).on("click", ".zoom-reset", function () {
    $(this).closest(".image-wrapper").find("img").css("width", "");
  });
}

function openModal(button, url, title, viewonly = false, drawerWidth = null, others = {}) {
  var reloadVal = false;
  if (others && typeof others === "object") {
    reloadVal = others.reload_on_close !== undefined ? others.reload_on_close : others.realod_on_close;
  } else if (typeof others === "boolean") {
    reloadVal = others;
  }
  var shouldReload = Boolean(reloadVal && reloadVal !== "false" && reloadVal !== 0);
  $("#modal-sidebar").data("reload", shouldReload).attr("data-reload", shouldReload ? "true" : "false");
  $("#modal-sidebar").data("others", others);

  // Auto responsive width if not provided manually
  if (!drawerWidth) {
    if (window.innerWidth <= 576) {
      drawerWidth = "98%"; // Mobile
    } else if (window.innerWidth <= 768) {
      drawerWidth = "70%"; // Tablet
    } else {
      drawerWidth = "50%"; // Desktop
    }
  } else {
    if (window.innerWidth <= 576) {
      drawerWidth = "98%"; // Mobile
    }
  }

  var $button = $(button); // Get the button element
  var originalText = $button.html(); // Store the original button text
  $button
    .prop("disabled", true)
    .html(
      `<span class="spinnerforajax"><span class="spinner-grow spinner-border-sm" role="status" aria-hidden="true"></span></span> ${originalText}`,
    );

  $("#modal-sidebar .modal-title").html(title);
  // $('#settings').modal('show');
  var thisModel = $("#settinsgs");
  $("body").on("click", '[data-close="model"]', function () {
    $(thisModel).hide();
  });
  $("#modal-sidebar .modal-body").html("");
  $(".loader-container").show();

  // Use jQuery AJAX to fetch modal content
  $.ajax({
    url: url,
    method: "GET",
    success: function (data) {
      if (drawerWidth) {
        $("#modal-sidebar").css("width", drawerWidth);
        $("#modal-sidebar").css("right", `-${drawerWidth}`);
      }
      //  $('[data-toggle="tooltip"]').tooltip();
      $("#modal-sidebar").addClass("open");
      $("body").addClass("drawer-opened");

      // Inject modal content into the page
      $("#modal-sidebar .modal-tab-content").html(data);
      $('[data-toggle="tooltip"]').tooltip();
      //  initTinyMCE();
      if (viewonly) {
        // search boxes view-only me bhi chalte rahen: [data-keep-editable] + DataTables ka search
        $("#modal-sidebar :input")
          .not('[data-keep-editable], .dataTables_filter input')
          .prop("readonly", true);
        $("#modal-sidebar select").prop("disabled", true);
        $("#modal-sidebar textarea").prop("readonly", true);
        $("#modal-sidebar :checkbox").prop("disabled", true);
        $("#modal-sidebar :file").prop("disabled", true);
        $('#modal-sidebar [type="submit"]').remove();
        // tinymce.editors.forEach(function (editor) {
        //   editor.setMode("readonly");
        // });
      }
      $(".loader-container").hide();
      $button.prop("disabled", false).html(originalText); // Reset button
    },
    error: function (xhr, status, error) {
      handleAjaxError(xhr, status, error);
      $(".loader-container").hide();
      $button.prop("disabled", false).html(originalText); // Reset button
    },
  });
}

function openModalAndDonotCloseLastModal(
  button,
  url,
  title,
  viewonly = false,
  drawerWidth = null,
) {
  const $button = $(button);
  const originalText = $button.html();

  // Spinner on button
  $button
    .prop("disabled", true)
    .html(
      `<span class="spinnerforajax"><span class="spinner-grow spinner-border-sm"></span></span> ${originalText}`,
    );

  // Responsive width
  if (!drawerWidth) {
    if (window.innerWidth <= 576) drawerWidth = "98%";
    else if (window.innerWidth <= 992) drawerWidth = "70%";
    else drawerWidth = "50%";
  }

  const instanceId = "sidebar-drawer-" + Date.now();

  // Create brand-new drawer (no header bar at all)
  const $drawer = $(`
    <div class="clean-sidebar-drawer" id="${instanceId}" style="width:${drawerWidth}; right:-${drawerWidth};">
      <!-- Tiny close button in top-right corner only -->
      <button type="button" class="clean-close-btn new-sidebar" data-close="model" aria-label="Close">
        <svg width="20" height="20" fill="white" viewBox="0 0 24 24" fill="true"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
      </button>

      <!-- Optional title (just text, no bar) -->
      ${title ? `<div class="clean-drawer-title">${title}</div>` : ""}

      <div class="clean-drawer-body">
        <div class="loader-container" style="display:block;text-align:center;padding:60px 20px;">
          <div class="spinner-border text-secondary" style="width:3rem;height:3rem;"></div>
        </div>
        <div class="drawer-content"></div>
      </div>
    </div>
  `);

  $("body").append($drawer).addClass("drawer-opened");

  // Slight visual stacking offset
  const stackOffset = ($(".clean-sidebar-drawer").length - 1) * 20;
  setTimeout(() => $drawer.css("right", stackOffset + "px"), 10);

  // Close only this drawer
  $drawer.on("click", ".clean-close-btn, [data-close='model']", function () {
    $drawer.css("right", `-${drawerWidth}`);
    setTimeout(() => {
      $drawer.remove();
      if ($(".clean-sidebar-drawer").length === 0) {
        $("body").removeClass("drawer-opened");
      }
    }, 350);
  });

  // Load content
  $.ajax({
    url: url,
    method: "GET",
    success: function (data) {
      $drawer.find(".drawer-content").html(data);
      $drawer.find(".loader-container").hide();
      $drawer.find('[data-toggle="tooltip"]').tooltip();

      if (viewonly) {
        $drawer
          .find(":input, select, textarea, :checkbox, :file")
          .prop({ readonly: true, disabled: true });
        $drawer.find('[type="submit"]').remove();
      }

      $button.prop("disabled", false).html(originalText);
    },
    error: function (xhr) {
      $drawer
        .find(".drawer-content")
        .html(
          `<div class="alert alert-danger m-4">Failed to load content (${xhr.status})</div>`,
        );
      $drawer.find(".loader-container").hide();
      $button.prop("disabled", false).html(originalText);
    },
  });
}

//Handles Errors
function handleAjaxError(xhr, status, error) {
  console.error("Error loading content:", status);
  console.error("Error loading content:", xhr.status);

  // Extract error message and details
  var errorMessage =
    xhr.responseJSON && xhr.responseJSON.message
      ? xhr.responseJSON.message
      : "An unexpected error occurred.";
  var errorDetails =
    xhr.responseJSON && xhr.responseJSON.details
      ? xhr.responseJSON.details
      : error;

  // Handle specific HTTP status codes
  if (xhr.status === 401) {
    Swal.fire({
      icon: "warning",
      title: "Session Expired",
      text: "Your session has expired. Please log in again.",
    }).then(() => {
      window.location.href = loginUrl;
    });
    return;
  } else if (xhr.status === 403) {
    Swal.fire({
      icon: "error",
      title: "Access Denied",
      text: "You do not have permission to perform this action.",
    });
  } else if (xhr.status === 404) {
    Swal.fire({
      icon: "error",
      title: "Not Found",
      text: "The requested resource could not be found.",
    });
  } else if (xhr.status === 500) {
    Swal.fire({
      icon: "error",
      title: "Server Error",
      text: "An internal server error occurred. Please try again later.",
    });
  } else if (status === "timeout") {
    Swal.fire({
      icon: "warning",
      title: "Timeout",
      text: "The request timed out. Please check your internet connection and try again.",
    });
  } else if (status === "error" && xhr.status === 0) {
    Swal.fire({
      icon: "error",
      title: "Internet Disconnected",
      text: "It seems you are not connected to the internet. Please check your connection.",
    });
  } else {
    Swal.fire({
      icon: "error",
      title: "Error",
      html: `<p>Error Code ${xhr.status}: ${errorMessage}</p><small>${errorDetails}</small>`,
    });
  }
}

function renderLoadingTable(tableId, rows) {
  // Select the table by ID
  const table = $(tableId);
  if (table.length === 0) {
    console.error("Table not found!");
    return;
  }

  // Find thead and count columns
  const thead = table.find("thead");
  if (thead.length === 0) {
    console.error("Thead not found! Please define <thead> with columns.");
    return;
  }

  const columns = thead.find("th").length; // Count the <th> elements
  if (columns === 0) {
    console.error("No columns found in <thead>!");
    return;
  }

  // Clear tbody if it exists
  let tbody = table.find("tbody");
  if (tbody.length === 0) {
    tbody = $("<tbody class='shimmer-table'></tbody>");
    table.append(tbody);
  } else {
    tbody.empty();
    tbody.addClass("shimmer-table");
  }

  // Generate rows and cells with loading-shimmer
  for (let i = 0; i < rows; i++) {
    const tr = $("<tr></tr>");
    for (let j = 0; j < columns; j++) {
      // const td = $(`<td colspan="${columns}">-<span class="loading-shimmer">Loading</span></td>`); // Add shimmer class
      const td = $(`<td >-<span class="loading-shimmer">Loading</span></td>`);
      tr.append(td);
    }
    tbody.append(tr);
  }
}

$(document).ready(function () {
  const body = $("body");
  const switchElement = $("#color-switch-1");

  // Check initial state from Laravel rendered class
  if (switchElement.is(":checked")) {
    body.addClass("layout-dark");
  }

  // On switch toggle
  switchElement.on("change", function () {
    if ($(this).is(":checked")) {
      body.addClass("layout-dark");
      saveTheme("dark");
    } else {
      body.removeClass("layout-dark");
      saveTheme("light");
    }
  });

  // Function to save the theme in cookies
  function saveTheme(theme) {
    $.ajax({
      url: "/set-layout-cookie",
      method: "POST",
      data: { layout: theme },
      headers: {
        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
      },
      success: function () {
        console.log("Cookie saved successfully");
      },
      error: function () {
        console.error("Failed to save cookie");
      },
    });
  }
});

// function initializeDynamicSelect2(selector, tableName, columnName, idColumn = 'id', enableTags = false, isMultiple = true) {
//   $(selector).select2({
//       ajax: {
//           url: '/dynamic-fetch-data', // Your dynamic route
//           type: 'GET',
//           dataType: 'json',
//           delay: 250,
//           data: function(params) {
//               return {
//                   search: params.term, // Search term
//                   table: tableName, // Dynamic table name
//                   column: columnName, // Dynamic column name
//                   idColumn: idColumn, // Dynamic column for ID
//                   enableTags: enableTags // Enable tag creation
//               };
//           },
//           processResults: function(data) {
//               return {
//                   results: data.items // Data from the server
//               };
//           }
//       },
//       minimumInputLength: 3, // Search after 3 characters
//       tags: enableTags, // Enable tag creation if no result found
//       multiple: isMultiple // Allow multiple selections
//   });
// }

function initializeDynamicSelect2(
  selector,
  tableName,
  columnName,
  idColumn = "id",
  enableTags = false,
  isMultiple = false,
  isSelectOnClose = true,
  isAllowClear = false,
) {
  const $el = $(selector);

  $el.select2({
    ajax: {
      url: "/dynamic-fetch-data",
      type: "GET",
      dataType: "json",
      delay: 250,
      data: function (params) {
        return {
          search: params.term || "",
          table: tableName,
          column: columnName,
          idColumn: idColumn,
          enableTags: enableTags,
          // data-active-only="1" on the select: only status = active rows
          activeOnly: $el.data("active-only") ? 1 : "",
        };
      },
      processResults: function (data) {
        // Manually insert the null/placeholder option at the beginning
        const items = isAllowClear
          ? [{ id: "all", text: "Select an option" }, ...data.items]
          : data.items;

        return {
          results: items,
        };
      },
    },
    minimumInputLength: 0,
    tags: enableTags,
    multiple: isMultiple,
    allowClear: isAllowClear,
    selectOnClose: isSelectOnClose,
    placeholder: "Select an option",
  });

  // Set the placeholder as selected by default
  // $el.val('').trigger('change');

  // Ensure placeholder remains selected when cleared
  $el.on("select2:clear", function () {
    console.log("dd");
    const newOption = new Option("Select an option", "", true, true);
    $(this).append(newOption).trigger("change");
  });

  // Optional: If you want to prevent selecting the placeholder option
  $el.on("select2:select", function (e) {
    if (e.params.data.id === "all") {
      $(this).val("").trigger("change");
    }
  });
}



function initializeDynamicSelect2_withbutton(
  selector,
  tableName,
  columnName,
  idColumn = "id",
  enableTags = false,
  isMultiple = false,
  isSelectOnClose = true,
  isAllowClear = false,
) {
  const $el = $(selector);

  if (!$el.length) {
    console.warn(`Select2 element "${selector}" not found.`);
    return;
  }

  // Remove previous Select2 instance if already initialized
  if ($el.hasClass("select2-hidden-accessible")) {
    $el.select2("destroy");
  }

  $el.select2({
    ajax: {
      url: "/dynamic-fetch-data",
      type: "GET",
      dataType: "json",
      delay: 250,

      data: function (params) {
        return {
          search: params.term || "",
          table: tableName,
          column: columnName,
          idColumn: idColumn,
          enableTags: enableTags,
        };
      },

      processResults: function (data) {
        const items = isAllowClear
          ? [
            {
              id: "all",
              text: "Select an option",
            },
            ...(data.items || []),
          ]
          : data.items || [];

        return {
          results: items,
        };
      },

      cache: true,
    },

    minimumInputLength: 0,
    tags: enableTags,
    multiple: isMultiple,
    allowClear: isAllowClear,
    selectOnClose: isSelectOnClose,
    placeholder: "Select an option",
  });

  // ==========================================
  // CLEAR
  // ==========================================

  $el
    .off("select2:clear.dynamicSelect2")
    .on("select2:clear.dynamicSelect2", function () {
      // Only clear value.
      // NO AJAX / NO FILTER REQUEST.
      $(this).val(null);
    });

  // ==========================================
  // "ALL" OPTION
  // ==========================================

  $el
    .off("select2:select.dynamicSelect2")
    .on("select2:select.dynamicSelect2", function (e) {
      if (e.params.data.id === "all") {
        // Only change value.
        // NO AJAX / NO FILTER REQUEST.
        $(this).val("");
      }
    });

  // ==========================================
  // RETURN NOTHING
  // ==========================================

  // This Select2 only initializes the dropdown.
  // Actual filter/data request will happen from button.
}

function initializeDynamicDependentSelect2_withbutton(
  selector,
  target,
  tableName,
  columnName,
  idColumn = "id",
  targetTable = null,
  targetColumn = null,
  targetDisplayColumn = "name",
  enableTags = false,
  isMultiple = false,
  isSelectOnClose = true,
  isAllowClear = false
) {
  const $el = $(selector);
  const $targetEl = $(target);

  if (!$el.length) {
    console.warn(`Source Select2 "${selector}" not found.`);
    return function () { };
  }

  if (!$targetEl.length) {
    console.warn(`Target Select2 "${target}" not found.`);
    return function () { };
  }

  // ==========================================
  // DESTROY OLD SELECT2
  // ==========================================

  if ($el.hasClass("select2-hidden-accessible")) {
    $el.select2("destroy");
  }

  if ($targetEl.hasClass("select2-hidden-accessible")) {
    $targetEl.select2("destroy");
  }

  // ==========================================
  // SOURCE SELECT2
  // ==========================================

  $el.select2({
    ajax: {
      url: "/dynamic-dependent-fetch-data",
      type: "GET",
      dataType: "json",
      delay: 250,

      data: function (params) {
        return {
          search: params.term || "",
          table: tableName,
          column: columnName,
          idColumn: idColumn,
          enableTags: enableTags,
          targetTable: targetTable,
          targetColumn: targetColumn,
          fetchMode: "source",
        };
      },

      processResults: function (data) {
        const items = isAllowClear
          ? [
            {
              id: "all",
              text: "Select an option",
            },
            ...(data.items || []),
          ]
          : data.items || [];

        return {
          results: items,
        };
      },

      cache: true,
    },

    minimumInputLength: 0,
    tags: enableTags,
    multiple: isMultiple,
    allowClear: isAllowClear,
    selectOnClose: isSelectOnClose,
    placeholder: "Select an option",
  });

  // ==========================================
  // TARGET SELECT2
  // ==========================================

  $targetEl.select2({
    ajax: {
      url: "/dynamic-dependent-fetch-data",
      type: "GET",
      dataType: "json",
      delay: 250,

      data: function (params) {
        return {
          search: params.term || "",
          table: targetTable,
          column: targetDisplayColumn,
          idColumn: "id",
          targetTable: targetTable,
          targetColumn: targetColumn,
          fetchMode: "target",
          sourceId: $el.val(),
        };
      },

      processResults: function (data) {
        const items = isAllowClear
          ? [
            {
              id: "all",
              text: "Select an option",
            },
            ...(data.items || []),
          ]
          : data.items || [];

        return {
          results: items,
        };
      },

      cache: true,
    },

    minimumInputLength: 0,
    allowClear: isAllowClear,
    placeholder: "Select an option",
  });

  // ==========================================
  // BUTTON REQUEST FUNCTION
  // ==========================================

  function fetchTargetData() {
    const selectedId = $el.val();

    // No source selected
    if (!selectedId || selectedId === "all") {
      $targetEl
        .empty()
        .val(null)
        .trigger("change.select2");

      return;
    }

    $.ajax({
      url: "/dynamic-dependent-fetch-data",
      type: "GET",

      data: {
        table: targetTable,
        column: targetDisplayColumn,
        idColumn: "id",
        targetTable: targetTable,
        targetColumn: targetColumn,
        fetchMode: "target",
        sourceId: selectedId,
      },

      beforeSend: function () {
        $targetEl.prop("disabled", true);
      },

      success: function (data) {
        const items = data.items || [];

        const options = items.map(function (item) {
          return new Option(
            item.text,
            item.id,
            false,
            false
          );
        });

        $targetEl
          .empty()
          .append(options)
          .val(null)
          .trigger("change.select2");
      },

      error: function (xhr, status, error) {
        console.error(
          "Dynamic dependent request failed:",
          error
        );

        console.error(
          "Response:",
          xhr.responseText
        );
      },

      complete: function () {
        $targetEl.prop("disabled", false);
      }
    });
  }

  // ==========================================
  // CLEAR SOURCE
  // ==========================================

  $el
    .off("select2:clear.dynamicDependent")
    .on("select2:clear.dynamicDependent", function () {

      // Clear target only.
      // NO AJAX REQUEST.
      $targetEl
        .empty()
        .val(null)
        .trigger("change.select2");
    });

  // ==========================================
  // ALL OPTION
  // ==========================================

  $el
    .off("select2:select.dynamicDependent")
    .on("select2:select.dynamicDependent", function (e) {

      if (e.params.data.id === "all") {

        // Clear source value.
        $(this).val("");

        // Clear target.
        // NO AJAX REQUEST.
        $targetEl
          .empty()
          .val(null)
          .trigger("change.select2");
      }
    });

  // ==========================================
  // IMPORTANT
  // ==========================================
  //
  // NO:
  //
  // $el.on("change", ...)
  //
  // NO:
  //
  // fetchTargetData();
  //
  // Request happens ONLY when returned
  // function is called manually.
  // ==========================================

  return fetchTargetData;
}

function filterationCommon_withbtn(
  url,
  loadmore = false,
  appenddiv = "filteredData",
  formId = "filterForm",
) {
  let $container = $("#" + appenddiv);
  let $form = $("#" + formId);

  // ==========================================
  // FIND CONTAINER
  // ==========================================

  if ($container.length === 0) {
    console.warn(
      `Container with ID "${appenddiv}" not found. Falling back to "filteredData".`,
    );

    appenddiv = "filteredData";
    $container = $("#" + appenddiv);

    if ($container.length === 0) {
      $container = $(
        "[data-filter-container], .filtered-data, .data-container, .ajax-content",
      ).first();

      if ($container.length > 0) {
        appenddiv = $container.attr("id") || "filteredData";
      } else {
        console.error(
          "No suitable container found for filtered data!"
        );

        return function () { };
      }
    }
  }

  // ==========================================
  // FIND FORM
  // ==========================================

  if ($form.length === 0) {
    console.warn(
      `Form with ID "${formId}" not found. Falling back to "filterForm".`,
    );

    formId = "filterForm";
    $form = $("#" + formId);

    if ($form.length === 0) {
      $form = $(
        "form[data-filter-form], .filter-form, form:has([name^='filter'])",
      ).first();

      if ($form.length > 0) {
        formId = $form.attr("id") || "filterForm";
      } else {
        console.error(
          "No suitable form found for filtering!"
        );

        return function () { };
      }
    }
  }

  // ==========================================
  // CSRF
  // ==========================================

  $.ajaxSetup({
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
  });

  // ==========================================
  // LOADING
  // ==========================================

  function showLoading() {
    if ($container.length) {
      renderLoadingTable(
        $container.find("table").length
          ? $container.find("table")
          : $container,
        12,
      );
    }
  }

  // ==========================================
  // FETCH DATA
  // ==========================================

  function fetch_data(formData) {
    showLoading();

    $.ajax({
      url: url,
      type: "POST",
      data: formData,

      success: function (data) {

        // Replace filtered content
        $container.html(data);

        // Reinitialize Select2
        $(".selectWithoutAjax").select2();

        // Reinitialize daterangepicker
        initializeDaterangepicker();

        // Attach query params
        attachQueryParams();
      },

      error: function (xhr, status, error) {

        console.error(
          "Filter AJAX Error:",
          error
        );

        if (typeof handleAjaxError === "function") {
          handleAjaxError(
            xhr,
            status,
            error
          );
        }
      },
    });
  }

  // ==========================================
  // UPDATE URL
  // ==========================================

  function updateUrlParams(formData) {

    const urlParams =
      new URLSearchParams(
        window.location.search
      );

    const newParams =
      new URLSearchParams(formData);

    // Collect base names of all fields present in the filter form
    const formFieldBaseNames = new Set();
    $form.find("[name]").each(function () {
      const name = $(this).attr("name");
      if (name && name !== "generatebtn" && name !== "_token") {
        formFieldBaseNames.add(name);
        formFieldBaseNames.add(name.replace(/\[\]$/, ""));
      }
    });

    // Remove any parameter in urlParams that belongs to this form
    const keysToDelete = [];
    for (const key of urlParams.keys()) {
      const baseKey = key.replace(/\[\d*\]$/, "");
      if (formFieldBaseNames.has(key) || formFieldBaseNames.has(baseKey)) {
        keysToDelete.push(key);
      }
    }
    keysToDelete.forEach(function (key) {
      urlParams.delete(key);
    });

    for (const [key] of newParams) {
      if (key !== "generatebtn" && key !== "_token") {
        urlParams.delete(key);
      }
    }

    // Add new parameters
    for (const [key, value] of newParams) {
      if (key === "generatebtn" || key === "_token") {
        continue;
      }

      if (value !== null && value !== undefined && value.toString().trim() !== "") {
        if (key.endsWith("[]")) {
          urlParams.append(key, value);
        } else {
          urlParams.set(key, value);
        }
      }
    }

    const queryString =
      urlParams.toString();

    const newUrl =
      queryString
        ? `${window.location.pathname}?${queryString}`
        : window.location.pathname;

    window.history.pushState(
      null,
      "",
      newUrl
    );
  }

  // ==========================================
  // FILTER REQUEST
  // ==========================================

  // keepPage = true: current page par hi raho (list refresh / pehla load URL ke page se)
  function runFilter(keepPage) {
    if (keepPage !== true) {
      $form.find('input[name="page"]').val(1);
    }

    const formData =
      $form.serialize();

    updateUrlParams(formData);

    fetch_data(formData);
  }

  // ==========================================
  // DATE RANGE INITIALIZATION
  // ==========================================

  function initializeDaterangepicker() {

    try {

      if ($("#date_range").length) {

        const $dateRange =
          $("#date_range");

        const existingValue =
          $dateRange.val();

        let startDate =
          moment().subtract(
            28,
            "days"
          );

        let endDate =
          moment();

        if (
          existingValue &&
          existingValue.includes(" - ")
        ) {

          const dates =
            existingValue.split(" - ");

          startDate =
            moment(
              dates[0],
              "YYYY-MM-DD"
            );

          endDate =
            moment(
              dates[1],
              "YYYY-MM-DD"
            );
        }

        // Prevent duplicate initialization
        if (
          $dateRange.data(
            "daterangepicker"
          )
        ) {

          $dateRange
            .data("daterangepicker")
            .remove();
        }

        $dateRange.daterangepicker({

          startDate: startDate,

          endDate: endDate,

          autoUpdateInput: false,

          locale: {
            format: "YYYY-MM-DD",
            cancelLabel: "Clear",
          },
        });

        if (!existingValue) {

          $dateRange.val(
            startDate.format(
              "YYYY-MM-DD"
            ) +
            " - " +
            endDate.format(
              "YYYY-MM-DD"
            )
          );
        }

        // Remove old events
        $dateRange.off(
          ".filteration"
        );

        // IMPORTANT:
        // Date change does NOT call runFilter().
        $dateRange.on(
          "apply.daterangepicker.filteration",
          function (ev, picker) {

            $(this).val(
              picker.startDate.format(
                "YYYY-MM-DD"
              ) +
              " - " +
              picker.endDate.format(
                "YYYY-MM-DD"
              )
            );

            // NO runFilter()
          }
        );

        $dateRange.on(
          "cancel.daterangepicker.filteration",
          function () {

            $(this).val("");

            // NO runFilter()
          }
        );
      }

    } catch (error) {

      console.error(
        "Daterangepicker initialization error:",
        error
      );
    }
  }

  // ==========================================
  // CUSTOM DATE RANGES
  // ==========================================

  function initializeCustomDateRanges() {

    // ========================================
    // DATERANGE
    // ========================================

    const $daterange =
      $('input[name="daterange"]');

    if ($daterange.length) {

      $daterange.daterangepicker({

        opens: "left",

        autoUpdateInput: false,

        locale: {
          cancelLabel: "Clear",
        },
      });

      $daterange.off(
        ".filteration"
      );

      $daterange.on(
        "apply.daterangepicker.filteration",
        function (ev, picker) {

          $(this).val(
            `${picker.startDate.format(
              "MM/DD/YYYY"
            )} - ${picker.endDate.format(
              "MM/DD/YYYY"
            )}`
          );

          // NO runFilter()
        }
      );

      $daterange.on(
        "cancel.daterangepicker.filteration",
        function (ev, picker) {

          ev.preventDefault();

          $(this).val("");

          picker.setStartDate(
            moment()
          );

          picker.setEndDate(
            moment()
          );

          // NO runFilter()
        }
      );
    }

    // ========================================
    // DATERANGE2
    // ========================================

    const $daterange2 =
      $('input[name="daterange2"]');

    if ($daterange2.length) {

      $daterange2.daterangepicker({

        opens: "left",

        autoUpdateInput: false,

        locale: {
          cancelLabel: "Clear",
        },
      });

      $daterange2.off(
        ".filteration"
      );

      $daterange2.on(
        "apply.daterangepicker.filteration",
        function (ev, picker) {

          $(this).val(
            `${picker.startDate.format(
              "MM/DD/YYYY"
            )} - ${picker.endDate.format(
              "MM/DD/YYYY"
            )}`
          );

          // NO runFilter()
        }
      );

      $daterange2.on(
        "cancel.daterangepicker.filteration",
        function (ev, picker) {

          ev.preventDefault();

          $(this).val("");

          picker.setStartDate(
            moment()
          );

          picker.setEndDate(
            moment()
          );

          // NO runFilter()
        }
      );
    }
  }

  // ==========================================
  // IMPORTANT:
  // NO FORM CHANGE EVENT
  // NO KEYUP EVENT
  // ==========================================

  /*
  Removed intentionally:

  $form.find("input, select")
      .on("change keyup", function () {
          runFilter();
      });

  */

  // ==========================================
  // PAGINATION
  // ==========================================

  $(document)
    .off("click", "#paginationLinks a")
    .on("click", "#paginationLinks a", function (e) {
      e.preventDefault();

      var href = $(this).attr("href");
      if (!href || href === "#" || href.indexOf("javascript") === 0) {
        return;
      }

      var page = 1;
      if (href.indexOf("page=") !== -1) {
        page = href.split("page=")[1].split("&")[0];
      } else {
        try {
          var urlObj = new URL(href, window.location.origin);
          page = urlObj.searchParams.get("page") || 1;
        } catch (err) {
          page = 1;
        }
      }

      $form.find('input[name="page"]').val(page);

      var formData = $form.serialize();
      if (formData.indexOf("page=") === -1) {
        formData += "&page=" + page;
      }

      updateUrlParams(formData);
      fetch_data(formData);
    });

  $(document)
    .off("change", "#per_page")
    .on("change", "#per_page", function (e) {
      e.preventDefault();

      var perPage = $(this).val();
      $form.find('input[name="per_page"]').val(perPage);
      $form.find('input[name="page"]').val(1);

      var formData = $form.serialize();
      if (formData.indexOf("per_page=") === -1) {
        formData += "&per_page=" + perPage;
      }

      updateUrlParams(formData);
      fetch_data(formData);
    });

  // ==========================================
  // INITIALIZE DATE PICKERS
  // ==========================================

  initializeDaterangepicker();

  initializeCustomDateRanges();

  // ==========================================
  // IMPORTANT
  // ==========================================
  //
  // NO initial runFilter()
  //
  // The request will ONLY happen when
  // the returned runFilter() function
  // is called.
  // ==========================================

  return runFilter;
}




function initializeDynamicDependentSelect2(
  selector,
  target,
  tableName,
  columnName,
  idColumn = "id",
  targetTable = null,
  targetColumn = null,
  targetDisplayColumn = "name",
  enableTags = false,
  isMultiple = false,
  isSelectOnClose = true,
  isAllowClear = false,
) {
  const $el = $(selector);
  const $targetEl = $(target);

  $targetEl.select2({
    ajax: {
      url: "/dynamic-dependent-fetch-data",
      dataType: "json",
      delay: 250,
      data: function (params) {
        return {
          search: params.term,
          table: targetTable,
          column: targetDisplayColumn,
          idColumn: "id",
          targetTable: targetTable,
          targetColumn: targetColumn,
          fetchMode: "target",
          sourceId: $el.val(),
        };
      },
      processResults: function (data) {
        const items = isAllowClear
          ? [{ id: "all", text: "Select an option" }, ...data.items]
          : data.items;
        return {
          results: items,
        };
      },
    },
    minimumInputLength: 0,
    allowClear: isAllowClear,
    placeholder: "Select an option",
  });

  $targetEl.on("select2:select", function (e) {
    if (e.params.data.id === "all") {
      $(this).val("").trigger("change");
    }
  });

  $el.select2({
    ajax: {
      url: "/dynamic-dependent-fetch-data",
      type: "GET",
      dataType: "json",
      delay: 250,
      data: function (params) {
        return {
          search: params.term || "",
          table: tableName,
          column: columnName,
          idColumn: idColumn,
          enableTags: enableTags,
          targetTable: targetTable,
          targetColumn: targetColumn,
          fetchMode: "source",
        };
      },
      processResults: function (data) {
        const items = isAllowClear
          ? [{ id: "all", text: "Select an option" }, ...data.items]
          : data.items;

        return {
          results: items,
        };
      },
    },
    minimumInputLength: 0,
    tags: enableTags,
    multiple: isMultiple,
    allowClear: isAllowClear,
    selectOnClose: isSelectOnClose,
    placeholder: "Select an option",
  });

  $el.on("change", function () {
    const selectedId = $(this).val();
    $targetEl.val(null).trigger("change");

    if (selectedId && selectedId !== "all") {
      $targetEl.select2("open");

      $.ajax({
        url: "/dynamic-dependent-fetch-data",
        data: {
          table: targetTable,
          column: targetDisplayColumn,
          fetchMode: "target",
          sourceId: selectedId,
        },
        success: function (data) {
          const options = data.items.map(
            (item) => new Option(item.text, item.id, true, true),
          );
          $targetEl.empty().append(options).trigger("change");
        },
      });
    }
  });

  $el.on("select2:clear", function () {
    $targetEl.val(null).trigger("change");
    const newOption = new Option("Select an option", "", true, true);
    $(this).append(newOption).trigger("change");
  });

  $el.on("select2:select", function (e) {
    if (e.params.data.id === "all") {
      $(this).val("").trigger("change");
    }
  });
}

function initializeDynamicDependentCall1Select2(
  selector,
  target,
  tableName,
  columnName,
  idColumn = "id",
  targetTable = null,
  targetColumn = null,
  targetDisplayColumn = "name",
  enableTags = false,
  isMultiple = false,
  isSelectOnClose = true,
  isAllowClear = false,
  extraFilters = {},
) {
  const $el = $(selector);
  const $targetEl = $(target);

  $targetEl.select2({
    ajax: {
      url: "/dynamic-dependent-fetch-data",
      dataType: "json",
      delay: 250,
      data: function (params) {
        return {
          search: params.term,
          table: targetTable,
          column: targetDisplayColumn,
          idColumn: "id",
          targetTable: targetTable,
          targetColumn: targetColumn,
          fetchMode: "target",
          sourceId: $el.val(),
          ...extraFilters,
        };
      },
      processResults: function (data) {
        return {
          results: data.items,
        };
      },
    },
    minimumInputLength: 0,
    allowClear: true,
    placeholder: "Select options",
  });
}
function initializeDynamicDependentCall1Select2All(
  selector,
  target,
  tableName,
  columnName,
  idColumn = "id",
  targetTable = null,
  targetColumn = null,
  targetDisplayColumn = "name",
  enableTags = false,
  isMultiple = false,
  isSelectOnClose = true,
  isAllowClear = false,
  extraFilters = {},
) {
  const $el = $(selector);
  const $targetEl = $(target);

  $targetEl.select2({
    ajax: {
      url: "/dynamic-dependent-fetch-data-all",
      dataType: "json",
      delay: 250,
      data: function (params) {
        return {
          search: params.term,
          table: targetTable,
          column: targetDisplayColumn,
          idColumn: "id",
          targetTable: targetTable,
          targetColumn: targetColumn,
          fetchMode: "target",
          sourceId: $el.val(),
          ...extraFilters,
        };
      },
      processResults: function (data) {
        return {
          results: data.items,
        };
      },
    },
    minimumInputLength: 0,
    allowClear: true,
    placeholder: "Select options",
  });
}

// Handle select change event
function handleSelectChange(selectElement) {
  const selectedValue = selectElement.value;
  console.log("Selected Value:", selectedValue);
  // You can add additional logic here if needed
}

// Initialize the Select2 on page load
// $(document).ready(function() {
//   initializeDynamicSelect2('#dynamicSelect2', 'users', 'name', true, true);
// });

$(document).ready(function () {
  $("body").on("change", "#imageUpload", function (event) {
    var file = event.target.files[0]; // Get the selected file
    if (file) {
      var reader = new FileReader();
      reader.onload = function (e) {
        $("#imagePreview").css(
          "background-image",
          "url(" + e.target.result + ")",
        ); // Set the blob URL
      };
      reader.readAsDataURL(file); // Read the file as a Data URL
    }
  });
});

(function (window, undefined) {
  "use strict";

  /*
  NOTE:
  ------
  PLACE HERE YOUR OWN JAVASCRIPT CODE IF NEEDED
  WE WILL RELEASE FUTURE UPDATES SO IN ORDER TO NOT OVERWRITE YOUR JAVASCRIPT CODE PLEASE CONSIDER WRITING YOUR SCRIPT HERE.  */
})(window);

/* ===== START: Select2 modal scroll fix (added 2026-11-06) =====
 * Problem: Select2 4.0.11 locks the modal's scroll position while a dropdown is open.
 * If Select2 is re-initialised or destroyed while that dropdown is open, the lock is
 * never removed, so the modal keeps jumping back up while scrolling.
 * Fix: close an open dropdown first (closing removes the lock), then run Select2 as usual.
 * To undo: delete everything from START to END.
 */
(function ($) {
    if (!$ || !$.fn || !$.fn.select2) return;

    var originalSelect2 = $.fn.select2;

    $.fn.select2 = function (options) {
        if (options === undefined || typeof options === 'object' || options === 'destroy') {
            this.each(function () {
                var instance = $(this).data('select2');
                if (instance && typeof instance.isOpen === 'function' && instance.isOpen()) {
                    instance.close();
                }
            });
        }
        return originalSelect2.apply(this, arguments);
    };

    // Keep Select2's own properties (defaults, amd) on the wrapper
    $.extend($.fn.select2, originalSelect2);
})(window.jQuery);
/* ===== END: Select2 modal scroll fix ===== */

/* ===== START: Drawer / modal scroll guard (added 2026-11-20) =====
 * Problem: sometimes the page or an open drawer stops scrolling.
 *  1. body.drawer-opened (overflow hidden) stayed on after a drawer was closed by some paths.
 *  2. A Select2 dropdown left open when the drawer content was replaced keeps its scroll lock
 *     on the drawer forever, so the drawer jumps back on every scroll.
 *  3. A Bootstrap modal closed abnormally leaves body.modal-open and padding-right.
 * Fix: whenever drawers / modals / popups change (and on scroll attempts), bring the page back
 * in line with what is really open. To undo: delete everything from START to END.
 */
(function ($) {
    if (!$) return;

    var SCROLL_PARENTS = '.modal-sidebar, .modal-sidebar-content, .modal-tab-content, .modal-body, .clean-sidebar-drawer, .clean-drawer-body';

    function anyDrawerOpen() {
        return $('.modal-sidebar.open').length > 0 || $('.clean-sidebar-drawer').length > 0;
    }

    // Remove Select2 scroll locks that no open dropdown needs any more
    function releaseSelect2Locks() {
        if ($('.select2-container--open').length) return;
        $(SCROLL_PARENTS).off('scroll.select2');
        $(window).off('scroll.select2 resize.select2 orientationchange.select2');
    }

    function syncScrollLock() {
        $('body').toggleClass('drawer-opened', anyDrawerOpen());

        // Bootstrap modal leftovers when no modal is showing
        if (!$('.modal.show').length && !$('.modal-backdrop').length) {
            $('body').removeClass('modal-open').css('padding-right', '');
        }
        // Inline overflow left on body / html by an interrupted popup
        if (!$('.modal.show').length && !$('.swal2-container').length) {
            document.body.style.removeProperty('overflow');
            document.documentElement.style.removeProperty('overflow');
        }

        releaseSelect2Locks();
    }

    var timer = null;
    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(syncScrollLock, 80);
    }
    window.syncDrawerScrollLock = syncScrollLock;

    $(function () {
        if (window.MutationObserver) {
            var observer = new MutationObserver(schedule);
            // Drawers opening / closing
            document.querySelectorAll('.modal-sidebar').forEach(function (el) {
                observer.observe(el, { attributes: true, attributeFilter: ['class'] });
            });
            // Clean drawers, popups and backdrops being added / removed
            observer.observe(document.body, { childList: true });
        }

        $(document)
            .on('hidden.bs.modal.scrollGuard', schedule)
            .on('click.scrollGuard', '.modal-sidebar-close, .clean-close-btn, [data-close="model"]', schedule)
            .on('keyup.scrollGuard', function (e) { if (e.key === 'Escape') schedule(); })
            .ajaxComplete(schedule);

        // Scrolling a drawer with no dropdown open: drop any stale Select2 lock right away
        $(document).on('wheel.scrollGuard touchstart.scrollGuard', SCROLL_PARENTS, function (e) {
            if ($('.select2-container--open').length) return;
            // The lock sits on every scrollable parent of the dropdown (drawer, table wrappers...)
            $(e.target).parents().addBack().off('scroll.select2');
            releaseSelect2Locks();
        });

        // Drawer content is about to be replaced: close open dropdowns first so they unlock
        $(document).on('mousedown.scrollGuard', '.modal-sidebar-close, .clean-close-btn', function () {
            $('.modal-sidebar .select2-hidden-accessible, .clean-sidebar-drawer .select2-hidden-accessible').each(function () {
                var s2 = $(this).data('select2');
                if (s2 && typeof s2.isOpen === 'function' && s2.isOpen()) s2.close();
            });
        });

        syncScrollLock();
    });
})(window.jQuery);
/* ===== END: Drawer / modal scroll guard ===== */
/* ===== START: Date input "Today" button ===== */
// Always-visible "Today" button inside every native date input, plus Ctrl+Alt shortcuts.
// Skips readonly/disabled and data-no-today. (Date-range inputs: Today is inside the picker, see below.)
(function ($) {
    if (!$) return;

    var SELECTOR = 'input[type="date"], input[type="datetime-local"]';
    var ICON_SPACE = 34;            // native calendar icon area
    var TEXT_SPACE = { 'date': 105, 'datetime-local': 185 };
    var FULL_W = 64, ICON_W = 24;
    var inputs = [];
    var queued = false;

    function pad(n) { return (n < 10 ? '0' : '') + n; }

    // Local date (not UTC) so late-night entries keep the right day; offset in days
    function dateValue(el, offset) {
        var d = new Date();
        d.setDate(d.getDate() + (offset || 0));
        var v = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        if (el.type === 'datetime-local') v += 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
        return v;
    }

    function isEligible(el, offset) {
        if (el.readOnly || el.disabled || el.hasAttribute('data-no-today')) return false;
        var day = dateValue(el, offset).slice(0, 10);
        if (el.min && day < el.min.slice(0, 10)) return false;
        if (el.max && day > el.max.slice(0, 10)) return false;
        return true;
    }

    function setDate(el, offset) {
        if (!isEligible(el, offset)) return;
        el.value = dateValue(el, offset);
        // Native events so jQuery, inline and addEventListener handlers all run
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    $('<style>').text(
        '.date-today-btn{position:absolute;z-index:3;display:none;margin:0;padding:0 8px;height:22px;font-size:11px;' +
        'font-weight:600;line-height:20px;color:#2f5bd3;background:#eef3ff;border:1px solid #c7d6fb;border-radius:11px;' +
        'cursor:pointer;white-space:nowrap}' +
        '.date-today-btn.compact{padding:0;width:22px;text-align:center}' +
        '.date-today-btn:hover{background:#2f5bd3;color:#fff;border-color:#2f5bd3}'
    ).appendTo('head');

    function attach(el) {
        if (el._todayBtn || el.hasAttribute('data-no-today')) return;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'date-today-btn';
        btn.tabIndex = -1;
        btn.title = 'Today';
        btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            setDate(el, 0);
        });
        el.parentNode.insertBefore(btn, el.nextSibling);
        el._todayBtn = btn;
        inputs.push(el);
        if (window.ResizeObserver) {
            new ResizeObserver(queueLayout).observe(el);
        }
    }

    function layout(el) {
        var btn = el._todayBtn;
        var w = el.offsetWidth, h = el.offsetHeight;
        var iconSpace = ICON_SPACE;
        var free = w - iconSpace - (TEXT_SPACE[el.type] || 105);
        var mode = !w || !h || !isEligible(el) ? '' : (free >= FULL_W ? 'full' : (free >= ICON_W ? 'compact' : ''));

        if (!mode) { if (btn.style.display !== 'none') btn.style.display = 'none'; return; }

        if (btn.getAttribute('data-mode') !== mode) {
            btn.setAttribute('data-mode', mode);
            btn.classList.toggle('compact', mode === 'compact');
            btn.innerHTML = mode === 'full' ? '<i class="fa fa-calendar-check-o"></i> Today' : '<i class="fa fa-calendar-check-o"></i>';
        }
        btn.style.display = 'block';

        // Measure from the button's own origin so any containing block works
        btn.style.top = '0px';
        btn.style.left = '0px';
        var o = btn.getBoundingClientRect();
        var r = el.getBoundingClientRect();
        btn.style.top = Math.round(r.top - o.top + (r.height - o.height) / 2) + 'px';
        btn.style.left = Math.round(r.right - o.left - o.width - iconSpace) + 'px';
    }

    function layoutAll() {
        queued = false;
        $(SELECTOR).each(function () { attach(this); });
        inputs = inputs.filter(function (el) {
            if (document.documentElement.contains(el)) return true;
            if (el._todayBtn && el._todayBtn.parentNode) el._todayBtn.parentNode.removeChild(el._todayBtn);
            return false;
        });
        inputs.forEach(layout);
    }

    function queueLayout() {
        if (queued) return;
        queued = true;
        (window.requestAnimationFrame || setTimeout)(layoutAll);
    }

    // AJAX forms, tabs, drawers: re-check when the DOM changes
    if (window.MutationObserver) {
        new MutationObserver(function (list) {
            for (var i = 0; i < list.length; i++) {
                var t = list[i].target;
                if (t && t.classList && t.classList.contains('date-today-btn')) continue;
                queueLayout();
                return;
            }
        }).observe(document.documentElement, {
            childList: true, subtree: true, attributes: true,
            attributeFilter: ['class', 'style', 'readonly', 'disabled', 'min', 'max']
        });
    }
    // Shortcuts on a focused date input: Ctrl+Alt+T today, +Y yesterday, +M tomorrow,
    // +number N days ahead (keep Ctrl+Alt held to type more digits, e.g. 1 then 5 = 15)
    var digits = '', digitsAt = 0;
    $(document).on('keydown', SELECTOR, function (e) {
        if (!e.ctrlKey || !e.altKey || e.shiftKey || e.metaKey) return;
        var code = e.originalEvent ? e.originalEvent.code : e.code;
        var offset = null;

        if (code === 'KeyT') offset = 0;
        else if (code === 'KeyY') offset = -1;
        else if (code === 'KeyM') offset = 1;
        else {
            var m = /^(?:Digit|Numpad)(\d)$/.exec(code || '');
            if (m) {
                digits = (Date.now() - digitsAt < 1000 ? digits : '') + m[1];
                digits = digits.slice(-3);
                digitsAt = Date.now();
                offset = parseInt(digits, 10);
            }
        }
        if (offset === null) return;
        e.preventDefault();
        setDate(this, offset);
    });
    $(document).on('keyup', SELECTOR, function (e) {
        if (e.key === 'Control' || e.key === 'Alt') digits = '';
    });

    $(window).on('resize load', queueLayout);
    $(document).on('shown.bs.modal shown.bs.tab shown.bs.collapse', queueLayout);
    $(queueLayout);
    // Pickers are often set up after page scripts run
    $(function () { setTimeout(queueLayout, 500); setTimeout(queueLayout, 1500); });
})(window.jQuery);
/* ===== END: Date input "Today" button ===== */
/* ===== START: Date range picker "Today" button ===== */
// Har daterangepicker ke footer me Clear aur Apply ke beech "Today": calendar me aaj tak ki date select karta hai;
// phir Apply dabane pe input bharta hai aur button wale filter page pe filter chalata hai. Library file nahi chhedi.
// Kisi picker pe na chahiye to input pe data-no-today lagayein.
(function ($) {
    if (!$) return;

    $('<style>').text(
        '.daterangepicker .drp-buttons .drp-today-btn{margin-left:8px}' +
        '.daterangepicker .drp-buttons .drp-today-btn i{margin-right:3px}'
    ).appendTo('head');

    function todayStart() {
        var d = new Date();
        return new Date(d.getFullYear(), d.getMonth(), d.getDate(), 0, 0, 0);
    }

    function todayEnd() {
        var d = new Date();
        return new Date(d.getFullYear(), d.getMonth(), d.getDate(), 23, 59, 59);
    }

    // minDate / maxDate ki wajah se aaj select ho sakta hai ya nahi
    function todayAllowed(picker) {
        try {
            var start = picker.parseDate(todayStart());
            if (picker.minDate && picker.minDate.isAfter(start, 'day')) return false;
            if (picker.maxDate && picker.maxDate.isBefore(start, 'day')) return false;
        } catch (e) { /* limits na parh sakein to button chalne dein */ }
        return true;
    }

    // Today: sirf calendar me date select karta hai (picker band nahi hota, filter nahi chalta).
    // Calendar me start date click ki ho (end abhi chuni nahi) to wahi start, end = aaj
    // (1 Dec click -> Today = 1 Dec - aaj). Warna dono aaj. Filter Apply dabane pe chalta hai.
    function selectToday(picker) {
        var keepStart = !picker.singleDatePicker && !picker.endDate && picker.startDate &&
            !picker.startDate.isAfter(picker.parseDate(todayStart()), 'day');
        if (!keepStart) picker.setStartDate(todayStart());
        picker.setEndDate(picker.singleDatePicker ? todayStart() : todayEnd());
        if (typeof picker.updateView === 'function') picker.updateView();
        picker._todayPicked = true;
    }

    // Today ke baad Apply, library ke Apply handler se PEHLE: dates pehle jaisi hi hon to library
    // callback nahi chalati, is liye purani date alag kar do taake callback (jo kai pages pe input
    // bharti hai) zaroor chale
    function beforeApply(picker) {
        if (!picker._todayPicked) return;
        try { picker.oldStartDate = picker.startDate.clone().subtract(1, 'day'); } catch (e) { }
    }

    // Today ke baad Apply, page ke apply handlers ke BAAD
    function afterApply(picker) {
        if (!picker._todayPicked) return;
        picker._todayPicked = false;
        var $el = picker.element;

        // Kisi page ne input na bhara ho to picker ke apne format me bhar do
        try {
            var fmt = picker.locale.format;
            var text = picker.singleDatePicker
                ? picker.startDate.format(fmt)
                : picker.startDate.format(fmt) + picker.locale.separator + picker.endDate.format(fmt);
            if ($el.is('input') && String($el.val() || '').indexOf(picker.startDate.format(fmt)) === -1) {
                $el.val(text).trigger('change');
            }
        } catch (e) { }

        // Button wale filter pages (filterationCommon_withbtn): Apply pe filter chalao
        var form = $el.closest('form')[0];
        if (form && form.id && window.filterRunners && typeof window.filterRunners[form.id] === 'function') {
            window.filterRunners[form.id]();
        }
    }

    // Native CustomEvent bhi document tak aata hai (picker ke baghair): sirf jQuery wala lein
    $(document).on('apply.daterangepicker', function (e, picker) {
        if (picker && picker.element) afterApply(picker);
    });
    $(document).on('cancel.daterangepicker', function (e, picker) {
        if (picker && picker.element) picker._todayPicked = false;
    });

    $(document).on('show.daterangepicker', function (e, picker) {
        if (!picker || !picker.container || !picker.element) return;
        picker._todayPicked = false;
        if (picker.element.is('[data-no-today]')) return;

        var $buttons = picker.container.find('.drp-buttons');
        if (!$buttons.length) return;

        var $btn = $buttons.find('.drp-today-btn');
        if (!$btn.length) {
            $btn = $('<button type="button" class="drp-today-btn"><i class="fa fa-calendar-check-o"></i>Today</button>')
                .addClass(picker.buttonClasses || 'btn btn-sm')
                .addClass('btn-outline-primary')
                .on('click', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    if (todayAllowed(picker)) selectToday(picker);
                });
            // Tarteeb: Clear, Today, Apply
            var $apply = $buttons.find('.applyBtn');
            if ($apply.length) {
                $btn.insertBefore($apply);
                // Apply pe direct handler: library ka (.drp-buttons pe delegated) is ke baad chalta hai
                $apply.on('click.drpToday', function () { beforeApply(picker); });
            } else {
                $btn.appendTo($buttons);
            }
        }

        // Har baar khulne par limits dobara (min / max badal sakti hain)
        $btn.prop('disabled', !todayAllowed(picker));
    });
})(window.jQuery);
/* ===== END: Date range picker "Today" button ===== */
