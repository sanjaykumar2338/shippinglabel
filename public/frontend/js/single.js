

//  Ship Paste Address
const ShipPasteAddressBtn = document.getElementById("ShipPasteAddress");
ShipPasteAddressBtn.addEventListener("click", () =>
{
  const ShipPasteAddressTextarea = document.getElementById(
    "ShipPasteAddressTextarea"
  );
  ShipPasteAddressTextarea.classList.toggle("hidden");

})

// Toggle Dynamically All Checkbox
function toggleDynamicallyChackbox (CheckboxId, InputWrapperId)
{
  const checkbox = document.getElementById(CheckboxId);
  const inputWrapper = document.getElementById(InputWrapperId);

  checkbox.addEventListener("change", () =>
  {
    inputWrapper.classList.toggle("hidden", !checkbox.checked);
  });
}

/* ****Input Section**** */
function updateFloatingLabels ()
{
  const wrappers = document.querySelectorAll(".floating-label-wrapper");

  wrappers.forEach((wrapper) =>
  {
    const input = wrapper.querySelector(".floating-input");
    const label = wrapper.querySelector(".floating-label");

    const updateLabel = () =>
    {
      if (document.activeElement === input || input.value.length > 0)
      {
        label.classList.add("small");
        label.classList.remove("large");
      } else
      {
        label.classList.add("large");
        label.classList.remove("small");
      }
    };

    // Initialize
    updateLabel();

    // Add event listeners
    input.addEventListener("focus", updateLabel);
    input.addEventListener("blur", updateLabel);
    input.addEventListener("input", updateLabel);
  });
}

// Call on page load
document.addEventListener("DOMContentLoaded", updateFloatingLabels);

/* ****Rubber Stamps**** */
toggleDynamicallyChackbox("rubberStampCheckbox", "rubberStampInputs");

/* ****Ship From**** */
document.addEventListener("DOMContentLoaded", () =>
{
  const shipFromWrapper = document.getElementById("shipFromWrapper");
  const shipFromSelect = document.getElementById("shipFromSelect");
  const shipFromOption = document.getElementById("shipFromOption");
  const caret = document.getElementById("shipFormCaretIcon");
  // Internal state
  let checkedBoxes = {
    ShipFrom: false,
  };

  // Toggle handler
  shipFromSelect.addEventListener("click", () =>
  {
    checkedBoxes.ShipFrom = !checkedBoxes.ShipFrom;

    if (checkedBoxes.ShipFrom)
    {
      shipFromWrapper.classList.remove(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      shipFromWrapper.classList.add("border-[#00a9ff]");
      caret.classList.add("rotate-180");

      shipFromOption.classList.remove("hidden");
      shipFromSelect.classList.add(
        "border-b-[1px]",
        "border-[#ccc]",
        "hover:border-[#00a9ff]",
        "hover:bg-[#d9f2ff]"
      );
    } else
    {
      shipFromWrapper.classList.add(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      shipFromWrapper.classList.remove("border-[#00a9ff]");

      shipFromOption.classList.add("hidden");
      shipFromSelect.classList.remove(
        "border-b-[1px]",
        "border-[#ccc]",
        "hover:border-[#00a9ff]",
        "hover:bg-[#d9f2ff]"
      );
      caret.classList.remove("rotate-180");
    }
  });
});

// State
let showCards = false;
/* ****Type of Packaging**** */
const PackagingCardsData = [
  {
    id: 1,
    title: "Envelope, Padded Envelope, Poly Bag, Soft Pack, or Box in a Bag",
    description:
      "Measure & use the Length and Width of the Envelope before putting anything in it",
    image: "./assets/images/SoftEnvelope.png",
  },
  {
    id: 2,
    title: "USPS Priority Mail Small Flat Rate Box",
    description: "Small Flat Rate Mailing Box only",
    image: "./assets/images/SmallFlatRateBox.png",
  },
  {
    id: 3,
    title: "USPS Priority Mail Medium Flat Rate Box",
    description:
      "Any Medium Flat Rate Box, including 1 (Top-Loading) and 2 (Side-Loading)",
    image: "./assets/images/MediumFlatRateBox.png",
  },
  {
    id: 4,
    title: "USPS Priority Mail Large Flat Rate Box",
    description:
      "Any Large Flat Rate Box, including APO/FPO or Board Game Flat Rate Boxes",
    image: "./assets/images/LargeFlatRateBox.png",
  },
  {
    id: 5,
    title: "USPS Priority Mail Flat Rate Envelope",
    description: "Non-padded Flat Rate Envelope including Small and Window",
    image: "./assets/images/FlatRateEnvelope.png",
  },
  {
    id: 6,
    title: "USPS Priority Mail Legal Flat Rate Envelope",
    description: "Priority Mail Legal Flat Rate Envelope",
    image: "./assets/images/FlatRateLegalEnvelope.png",
  },
  {
    id: 7,
    title: "USPS Priority Mail Padded Flat Rate Envelope",
    description: "Flat Rate-branded Padded Envelope only",
    image: "./assets/images/FlatRatePaddedEnvelope.png",
  },
  {
    id: 8,
    title: "USPS Priority Mail Express Padded Flat Rate Envelope",
    description: "Express-branded only",
    image: "./assets/images/ExpressFlatRatePaddedEnvelope.png",
  },
  {
    id: 9,
    title: "USPS Priority Mail Express Legal Flat Rate Envelope",
    description: "Express-branded only",
    image: "./assets/images/ExpressFlatRateLegalEnvelope.png",
  },
  {
    id: 10,
    title: "USPS Priority Mail Express Flat Rate Envelope",
    description: "Express-branded non-padded only",
    image: "./assets/images/ExpressFlatRateEnvelope.png",
  },
  {
    id: 11,
    title: "UPS Express Envelope",
    description: "UPS-branded Envelope for letter-sized documents",
    image: "./assets/images/01.png",
  },
  {
    id: 12,
    title: "UPS Small Express Box",
    description: "UPS-branded box for small-sized shipments",
    image: "./assets/images/2a.png",
  },
  {
    id: 13,
    title: "UPS Medium Express Box",
    description: "UPS-branded box for medium-sized shipments",
    image: "./assets/images/2b.png",
  },
  {
    id: 14,
    title: "UPS Large Express Box",
    description: "UPS-branded box for large-sized shipments",
    image: "./assets/images/2c.png",
  },
  {
    id: 15,
    title: "UPS Express Tube",
    description:
      "UPS-branded triangular box for rolled documents (blueprints, posters, etc.)",
    image: "./assets/images/03.png",
  },
  {
    id: 16,
    title: "UPS Express Pak",
    description: "UPS-branded poly envelope",
    image: "./assets/images/04.png",
  },
];
document.addEventListener("DOMContentLoaded", () =>
{
  const toggleCard = document.getElementById("toggleCard");
  const cardContainer = document.getElementById("packagingCardsContainer");
  const wrapper = document.getElementById("packagingWrapper");
  const caret = document.getElementById("caretIcon");
  toggleCard.addEventListener("click", () =>
  {
    showCards = !showCards;
    cardContainer.innerHTML = "";
    toggleCard.classList.add("hover:bg-[#d9f2ff]");

    if (showCards)
    {
      wrapper.classList.remove("border-gray-300");
      wrapper.classList.add("border-[#00a9ff]");
      caret.classList.add("rotate-180");
      PackagingCardsData.forEach((card, index) =>
      {
        const cardDiv = document.createElement("div");
        cardDiv.className = `w-full flex items-center justify-between p-[10px] border-[#ccc] hover:border-[#00a9ff] cursor-pointer ${ index === 0 ? "border-t-[1px]" : ""
          } ${ index !== PackagingCardsData.length - 1 ? "border-b-[1px]" : ""
          } hover:bg-[#d9f2ff]`;

        cardDiv.innerHTML = `
          <div class="flex items-center">
            <img src="${ card.image }" alt="Parcel" class="w-[130px] h-[130px] object-cover" />
            <div class="ml-[.9em]">
              <h1 class="text-[1em] font-[400] text-[#030303]">${ card.title }</h1>
              <p class="text-[.824em] font-[400] text-[#999] mt-[3px]">${ card.description }</p>
            </div>
          </div>
        `;

        cardContainer.appendChild(cardDiv);
      });
    } else
    {
      toggleCard.classList.remove("hover:bg-[#d9f2ff]");
      wrapper.classList.add("border-gray-300");
      wrapper.classList.remove("border-[#00a9ff]");
      caret.classList.remove("rotate-180");
    }
  });
});

/* ****insurance**** */
toggleDynamicallyChackbox("insuranceCheckbox", "insuranceInputWrapper");

/* ****Extra Services**** */
function ExtraServicesWrapper ()
{
  const ExtraServicesCheckbox = document.getElementById(
    "ExtraServicesCheckbox"
  );
  const inputWrapper = document.getElementById("ExtraServicesWrapper");
  const inputWrapperPlusIcon = document.getElementById(
    "ExtraServicesWrapperPlusIcon"
  );
  const inputWrapperMinusIcon = document.getElementById(
    "ExtraServicesWrapperMinusIcon"
  );

  ExtraServicesCheckbox.addEventListener("click", () =>
  {
    inputWrapperPlusIcon.classList.toggle("hidden");
    inputWrapperMinusIcon.classList.toggle("hidden");
    inputWrapper.classList.toggle("hidden");
  });
}
ExtraServicesWrapper();
/* ****Extra Services**** --- Inside */
/* ****Signature Confirmation**** */
document.addEventListener("DOMContentLoaded", () =>
{
  const mainCheckbox = document.getElementById("signatureCheckbox");
  const optionsWrapper = document.getElementById("signatureOptionsWrapper");
  const signatureToggle = document.getElementById("signatureToggle");
  const signatureOption = document.getElementById("signatureOption");

  let optionOpen = false;

  mainCheckbox.addEventListener("change", () =>
  {
    if (mainCheckbox.checked)
    {
      optionsWrapper.classList.remove("hidden");
    } else
    {
      optionsWrapper.classList.add("hidden");
      signatureOption.classList.add("hidden");
      optionOpen = false;

      // Reset styles
      optionsWrapper.classList.add(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      optionsWrapper.classList.remove("border-[#00a9ff]");
    }
  });

  signatureToggle.addEventListener("click", () =>
  {
    optionOpen = !optionOpen;

    if (optionOpen)
    {
      signatureOption.classList.remove("hidden");
      optionsWrapper.classList.remove(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      optionsWrapper.classList.add("border-[#00a9ff]");
      signatureToggle.classList.add(
        "hover:bg-[#d9f2ff]",
        "border-b-[1px]",
        "border-[#ccc]",
        "hover:border-[#00a9ff]"
      );
    } else
    {
      signatureOption.classList.add("hidden");
      optionsWrapper.classList.add(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      optionsWrapper.classList.remove("border-[#00a9ff]");
      signatureToggle.classList.remove(
        "hover:bg-[#d9f2ff]",
        "border-b-[1px]",
        "border-[#ccc]",
        "hover:border-[#00a9ff]"
      );
    }
  });
});

const extraServicesTittle = document.getElementById("TittleExtraServices");
let signatureCheckboxCheck = false;
let qualifiesforMediaMailCheck = false;
let IrregularPackageCheck = false;

document
  .getElementById("signatureCheckbox")
  .addEventListener("change", function ()
  {
    const isChecked = this.checked; // true if checked, false if not
    signatureCheckboxCheck = isChecked;
  });
document
  .getElementById("qualifiesforMediaMail")
  .addEventListener("change", function ()
  {
    const isChecked = this.checked; // true if checked, false if not
    qualifiesforMediaMailCheck = isChecked;
  });
document
  .getElementById("IrregularPackage")
  .addEventListener("change", function ()
  {
    const isChecked = this.checked; // true if checked, false if not
    IrregularPackageCheck = isChecked;
  });

// Function to update the title based on checkbox states
if (signatureCheckboxCheck === true)
{
  extraServicesTittle.removeChild(document.getElementById("NoExtraServicesSpan"));
  const span = document.createElement("span");
  span.id = "signatureConfirmationSpan";
  span.innerHTML = "Signature Confirmation, ";
  extraServicesTittle.appendChild(span);
}

/* ****Hazardous Materials**** */
toggleDynamicallyChackbox(
  "HazardousMaterialsCheckbox",
  "HazardousMaterialsInputWrapper"
);

/* ****Customs Form**** */
toggleDynamicallyChackbox("CustomsFormCheckbox", "CustomsFormInputWrapper");

/* ****Save Package**** */
toggleDynamicallyChackbox("SavePackageCheckbox", "SavePackageInputWrapper");

/* ****Package Content Type**** */
document.addEventListener("DOMContentLoaded", () =>
{
  const wrapper = document.getElementById("packageContentTypeWrapper");
  const toggle = document.getElementById("packageToggle");
  const option1 = document.getElementById("contentOption1");
  const option2 = document.getElementById("contentOption2");

  let isOpen = false;

  toggle.addEventListener("click", () =>
  {
    isOpen = !isOpen;

    if (isOpen)
    {
      // Styling on open
      wrapper.classList.remove(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      wrapper.classList.add("border-[#00a9ff]");
      toggle.classList.add(
        "hover:bg-[#d9f2ff]",
        "border-b-[1px]",
        "border-[#ccc]",
        "hover:border-[#00a9ff]"
      );

      // Show content options
      option1.classList.remove("hidden");
      option2.classList.remove("hidden");
    } else
    {
      // Reset styling
      wrapper.classList.add(
        "border-gray-300",
        "bg-gradient-to-b",
        "from-[#fff]",
        "to-[#ebebebeb]"
      );
      wrapper.classList.remove("border-[#00a9ff]");
      toggle.classList.remove(
        "hover:bg-[#d9f2ff]",
        "border-b-[1px]",
        "border-[#ccc]",
        "hover:border-[#00a9ff]"
      );

      // Hide options
      option1.classList.add("hidden");
      option2.classList.add("hidden");
    }
  });
});

const API_ENDPOINTS = {
  csrf: "/api/csrf-token",
  validateAddress: "/api/address/validate",
  rateQuote: "/api/rates/quote",
};

const apiClient = (() =>
{
  let token = null;
  let tokenPromise = null;

  async function ensureToken ()
  {
    if (token)
    {
      return token;
    }

    if (!tokenPromise)
    {
      tokenPromise = fetch(API_ENDPOINTS.csrf, {
        credentials: "include",
        headers: {
          Accept: "application/json",
        },
      })
        .then(async (response) =>
        {
          if (!response.ok)
          {
            throw new Error("Unable to initialize CSRF token. Please refresh and try again.");
          }

          const data = await response.json();
          if (!data?.token)
          {
            throw new Error("CSRF token missing from response.");
          }

          token = data.token;
          return token;
        })
        .finally(() =>
        {
          tokenPromise = null;
        });
    }

    return tokenPromise;
  }

  async function post (url, payload)
  {
    await ensureToken();

    const response = await fetch(url, {
      method: "POST",
      credentials: "include",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-CSRF-TOKEN": token,
      },
      body: JSON.stringify(payload),
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok)
    {
      const messages =
        Array.isArray(data?.messages) && data.messages.length
          ? data.messages
          : [data?.message || "Request failed. Please try again."];

      throw new Error(messages.join(" "));
    }

    return data;
  }

  return { post };
})();

function valueOf (id)
{
  const el = document.getElementById(id);
  return el ? el.value.trim() : "";
}

function collectShipToData ()
{
  return {
    name: valueOf("to-name"),
    address1: valueOf("to-address1"),
    address2: valueOf("to-address2"),
    city: valueOf("to-city"),
    state: valueOf("to-state"),
    postal_code: valueOf("to-postal-code"),
    country_code: (document.getElementById("to-country")?.value || "US").toUpperCase(),
  };
}

function setNormalizedAddress (normalized = {})
{
  const mapping = {
    "to-address1": "address_line1",
    "to-address2": "address_line2",
    "to-city": "city_locality",
    "to-state": "state_province",
    "to-postal-code": "postal_code",
  };

  Object.entries(mapping).forEach(([inputId, key]) =>
  {
    if (normalized[key])
    {
      const element = document.getElementById(inputId);
      if (element)
      {
        element.value = normalized[key];
      }
    }
  });

  if (normalized.country_code)
  {
    const countrySelect = document.getElementById("to-country");
    if (countrySelect)
    {
      countrySelect.value = normalized.country_code;
    }
  }
}

function showAddressFeedback (result)
{
  const feedback = document.getElementById("address-validation-feedback");
  if (!feedback)
  {
    return;
  }

  const baseClasses = ["mt-4", "rounded-md", "p-4", "text-sm", "border"];
  feedback.className = baseClasses.join(" ");

  const status = (result?.status || "unknown").toLowerCase();

  if (status === "verified")
  {
    feedback.classList.add("bg-green-50", "border-green-300", "text-green-800");
  } else if (status === "warning")
  {
    feedback.classList.add("bg-yellow-50", "border-yellow-300", "text-yellow-800");
  } else
  {
    feedback.classList.add("bg-red-50", "border-red-300", "text-red-800");
  }

  const messages = Array.isArray(result?.messages) ? result.messages : [];
  const listItems = messages.map((message) => `<li>${ message }</li>`).join("");

  let normalizedSummary = "";
  if (result?.normalized)
  {
    const parts = [
      result.normalized.address_line1,
      result.normalized.address_line2,
      result.normalized.city_locality,
      result.normalized.state_province,
      result.normalized.postal_code,
      result.normalized.country_code,
    ]
      .filter(Boolean)
      .join(", ");

    if (parts.length)
    {
      normalizedSummary = `<p class="mt-2 text-xs text-gray-700"><strong>Normalized:</strong> ${ parts }</p>`;
    }
  }

  feedback.innerHTML = `
    <p class="font-semibold">Address status: ${ status.toUpperCase() }</p>
    ${ messages.length ? `<ul class="list-disc pl-5 mt-2 space-y-1">${ listItems }</ul>` : "" }
    ${ normalizedSummary }
  `;
}

function showAddressError (message)
{
  showAddressFeedback({
    status: "error",
    messages: [message],
  });
}

function parseNumber (value)
{
  const parsed = parseFloat(value);
  return Number.isFinite(parsed) ? parsed : 0;
}

function buildPackagePayload ()
{
  const length = parseNumber(valueOf("package-length"));
  const width = parseNumber(valueOf("package-width"));
  const height = parseNumber(valueOf("package-height"));

  const pounds = parseNumber(valueOf("weight-pounds"));
  const ounces = parseNumber(valueOf("weight-ounces"));
  const totalOunces = pounds * 16 + ounces;

  const MIN_WEIGHT_OUNCES = 0.16;

  if (!Number.isFinite(totalOunces) || totalOunces < MIN_WEIGHT_OUNCES)
  {
    throw new Error("Package weight is required and must be greater than zero.");
  }

  if (length <= 0 || width <= 0 || height <= 0)
  {
    throw new Error("Package dimensions are required.");
  }

  return {
    type: "custom",
    weight_lb: Number(pounds.toFixed(2)),
    weight_oz: Number(ounces.toFixed(2)),
    length_in: Number(length.toFixed(2)),
    width_in: Number(width.toFixed(2)),
    height_in: Number(height.toFixed(2)),
    package_code: null,
  };
}

function insuranceValue ()
{
  const checkbox = document.getElementById("insuranceCheckbox");
  if (!checkbox?.checked)
  {
    return null;
  }

  const value = parseNumber(valueOf("insurance-value"));
  return value > 0 ? Number(value.toFixed(2)) : null;
}

function clearRateResults ()
{
  const container = document.getElementById("rate-results");
  if (container)
  {
    container.innerHTML = "";
  }
}

function showRateError (message)
{
  const container = document.getElementById("rate-results");
  if (!container)
  {
    return;
  }

  container.innerHTML = `
    <div class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
      ${ message }
    </div>
  `;
}

function renderRates (response)
{
  const container = document.getElementById("rate-results");
  if (!container)
  {
    return;
  }

  const results = Array.isArray(response?.results) ? response.results : [];
  container.innerHTML = "";

  if (!results.length)
  {
    showRateError("No rates available for these inputs.");
    return;
  }

  const list = document.createElement("div");
  list.className = "space-y-3";

  results.forEach((rate) =>
  {
    const card = document.createElement("div");
    card.className =
      "rounded-lg border border-gray-200 bg-white p-4 shadow-sm transition hover:border-[#00a9ff]";

    const delivery = rate.delivery_days
      ? `<p class="text-sm text-gray-500">Estimated delivery in ${ rate.delivery_days } day(s)</p>`
      : "";

    const eta = rate.eta ? `<p class="text-xs text-gray-400 mt-1">ETA: ${ new Date(rate.eta).toLocaleDateString() }</p>` : "";

    card.innerHTML = `
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-lg font-semibold text-gray-900">${ rate.carrier_name || "Carrier" }</p>
          <p class="text-sm text-gray-600">${ rate.service_name || rate.service_code || "Service" }</p>
          ${ delivery }
          ${ eta }
        </div>
        <div class="text-right">
          <p class="text-sm text-gray-500 line-through">
            Base: ${ (rate.base_price ?? 0).toFixed(2) } ${ rate.currency || response.currency || "USD" }
          </p>
          <p class="text-2xl font-bold text-[#2ca200]">
            ${ (rate.display_price ?? 0).toFixed(2) } ${ rate.currency || response.currency || "USD" }
          </p>
          <p class="text-xs text-gray-500">
            Margin applied: ${ (rate.margin_percent ?? 0).toFixed(2) }%
          </p>
        </div>
      </div>
    `;

    list.appendChild(card);
  });

  container.appendChild(list);
}

async function validateShipTo ({ silent = false } = {})
{
  const address = collectShipToData();

  if (!address.address1 || !address.city || !address.state || !address.postal_code)
  {
    const message = "Please complete the recipient address before validating.";
    if (!silent)
    {
      showAddressError(message);
    }
    throw new Error(message);
  }

  try
  {
    const result = await apiClient.post(API_ENDPOINTS.validateAddress, address);
    if (!silent)
    {
      showAddressFeedback(result);
    }

    if (result?.normalized)
    {
      setNormalizedAddress(result.normalized);
    }

    return result;
  } catch (error)
  {
    if (!silent)
    {
      showAddressError(error.message);
    }
    throw error;
  }
}

async function handleValidateClick (event)
{
  event.preventDefault();
  await validateShipTo({ silent: false }).catch(() =>
  {
    /* handled in validateShipTo */
  });
}

async function handleRatesClick (event)
{
  event.preventDefault();
  const button = event.currentTarget;
  if (!button)
  {
    return;
  }

  clearRateResults();

  const originalText = button.textContent;
  button.disabled = true;
  button.textContent = "Fetching rates...";

  try
  {
    const validation = await validateShipTo({ silent: false });

    if (validation?.status === "error")
    {
      throw new Error("Please resolve address validation issues before getting rates.");
    }

    const payload = {
      to_address: collectShipToData(),
      package: buildPackagePayload(),
      ship_date: null,
      insurance: insuranceValue(),
    };

    const response = await apiClient.post(API_ENDPOINTS.rateQuote, payload);
    renderRates(response);
  } catch (error)
  {
    showRateError(error.message);
  } finally
  {
    button.disabled = false;
    button.textContent = originalText;
  }
}

document.addEventListener("DOMContentLoaded", () =>
{
  const feedback = document.getElementById("address-validation-feedback");
  const shipToSection = document
    .getElementById("ShipPasteAddressTextarea")
    ?.closest("section");

  if (shipToSection && feedback)
  {
    const validateButton = document.createElement("button");
    validateButton.id = "validate-address-button";
    validateButton.type = "button";
    validateButton.textContent = "Validate Address";
    validateButton.className =
      "mt-4 inline-flex items-center justify-center rounded-md border border-[#0086ff] bg-[#00a9ff] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0086ff]";

    shipToSection.insertBefore(validateButton, feedback);
    validateButton.addEventListener("click", handleValidateClick);
  }

  const fetchRatesButton = document.getElementById("fetch-rates-button");
  if (fetchRatesButton)
  {
    fetchRatesButton.addEventListener("click", handleRatesClick);
  }
});
