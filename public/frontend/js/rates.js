document.addEventListener("DOMContentLoaded", () =>
{
  const rateForm = document.getElementById("rateQuoteForm");
  if (!rateForm) return;

  const rateErrors = document.getElementById("rateErrors");
  const rateSuccess = document.getElementById("rateSuccess");
  const rateResults = document.getElementById("rateResults");
  const paymentSection = document.getElementById("paymentSection");
  const paymentSummary = document.getElementById("paymentSummary");
  const confirmPaymentButton = document.getElementById("confirmPaymentButton");
  const cancelPaymentButton = document.getElementById("cancelPaymentButton");
  const paymentElementContainer = document.getElementById("payment-element");
  const paymentError = document.getElementById("paymentError");
  const submitButton = document.getElementById("rateQuoteSubmit");
  const submitSpinner = document.getElementById("rateQuoteSpinner");
  const submitButtonText = document.getElementById("rateQuoteSubmitText");

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
  const stripePublicKey = window.appConfig?.stripePublicKey || "";

  const packageSelect = document.getElementById("packageSelect");
  const packageHelp = document.getElementById("packageHelp");
  const dimensionSection = document.getElementById("dimensionSection");
  const dimensionInputs = document.querySelectorAll("[data-custom-input]");
  const shipFromSelect = document.getElementById("ship_from_address_id");
  const shipFromSummary = document.getElementById("shipFromSummary");
  const shipFromSummaryContent = document.getElementById("shipFromSummaryContent");
  const shipFromFormContainer = document.getElementById("shipFromFormContainer");
  const shipFromFormError = document.getElementById("shipFromFormError");
  const saveShipFromAddressButton = document.getElementById("saveShipFromAddressButton");
  const cancelShipFromAddressButton = document.getElementById("cancelShipFromAddressButton");
  const editShipFromAddressButton = document.getElementById("editShipFromAddressButton");
  const cancelEditShipFromAddressButton = document.getElementById("cancelEditShipFromAddressButton");
  const shipToCountrySelect = document.getElementById("to_country_code");
  const shipToPostalWrapper = document.getElementById("toPostalWrapper");
  const shipToPostalInput = document.getElementById("to_postal_code");
  const shipToPostalLabel = shipToPostalWrapper?.querySelector(".floating-label");
  const referenceToggle = document.getElementById("enableReferenceFields");
  const referenceFields = document.getElementById("referenceFields");
  const referenceInputs = referenceFields ? Array.from(referenceFields.querySelectorAll("input")) : [];
  const pasteShipToAddressButton = document.getElementById("pasteShipToAddress");

  const CREATE_NEW_ADDRESS_VALUE = "__create_new_ship_from__";
  if (saveShipFromAddressButton && !saveShipFromAddressButton.dataset.defaultText)
  {
    saveShipFromAddressButton.dataset.defaultText = saveShipFromAddressButton.textContent || "Save Address";
  }

  let shipFromAddresses = [];
  let fallbackShipFrom = null;
  let isSavingShipFrom = false;
  let lastShipFromSelection = "";
  let editingShipFromId = null;

  let carriers = [];
  let selectedCarrier = null;
  let selectedCarrierId = null;
  let selectedService = null;
  let selectedServiceCode = null;
  let selectedPackage = null;
  let selectedPackageCode = null;
  let selectedPresetDimensions = null;
  let selectedPackageRequiresDimensions = false;
  const carriersById = new Map();
  const packagesByKey = new Map();
  let packageEntries = [];
  let selectedPackageKey = "";
  let shipmentId = null;
  let ratesMap = new Map();
  let selectedRateKey = null;
  let lastRatesCurrency = "USD";
  let stripeInstance = null;
  let elements = null;
  let paymentElement = null;
  let selectedRate = null;
  let paymentIntentId = null;
  let paymentIntentStatus = null;
  const MIN_WEIGHT_OUNCES = 0.16;
  const countriesRequiringPostalCode = new Set(["US", "CA"]);

  const updateShipToPostalLabel = () =>
  {
    if (!shipToPostalLabel) return;

    const selectedCountry = shipToCountrySelect?.value?.toUpperCase() || "";
    shipToPostalLabel.textContent = selectedCountry === "US" ? "Zipcode" : "Postal Code";
  };

  updateShipToPostalLabel();
  shipToCountrySelect?.addEventListener("change", updateShipToPostalLabel);

  const toggleReferenceFields = () =>
  {
    if (!referenceFields) return;

    if (referenceToggle?.checked)
    {
      referenceFields.classList.remove("hidden");
    } else
    {
      referenceFields.classList.add("hidden");
      referenceInputs.forEach((input) =>
      {
        input.value = "";
      });
    }
  };

  toggleReferenceFields();
  referenceToggle?.addEventListener("change", toggleReferenceFields);

  pasteShipToAddressButton?.addEventListener("click", () =>
  {
    document.getElementById("to_address1")?.focus();
  });

  const getShipFromFields = () =>
  {
    if (!shipFromFormContainer) return [];
    return Array.from(shipFromFormContainer.querySelectorAll("[data-ship-from-field]"));
  };

  const sortShipFromAddresses = () =>
  {
    shipFromAddresses.sort((a, b) =>
    {
      if (a.is_default && !b.is_default) return -1;
      if (!a.is_default && b.is_default) return 1;

      const labelA = (a.nickname || a.name || "").toLowerCase();
      const labelB = (b.nickname || b.name || "").toLowerCase();

      if (labelA < labelB) return -1;
      if (labelA > labelB) return 1;
      return 0;
    });
  };

  const formatCityStatePostal = (address) =>
  {
    const parts = [];
    if (address.city) parts.push(address.city);
    const stateAndPostal = [address.state, address.postal_code].filter(Boolean).join(" ").trim();
    if (stateAndPostal) parts.push(stateAndPostal);
    return parts.join(", ");
  };

  const buildAddressLabel = (address, { fallback = false } = {}) =>
  {
    if (!address) return fallback ? "Account default address" : "Saved address";

    const labelParts = [];

    if (fallback)
    {
      labelParts.push("Account default");
    } else if (address.nickname)
    {
      labelParts.push(address.nickname);
    } else if (address.name)
    {
      labelParts.push(address.name);
    }

    const cityState = formatCityStatePostal(address);
    if (cityState)
    {
      labelParts.push(cityState);
    }

    return labelParts.length ? labelParts.join(" • ") : (fallback ? "Account default address" : "Saved address");
  };

  const appendSummaryLine = (text, className = "") =>
  {
    if (!shipFromSummaryContent || !text) return;

    const line = document.createElement("div");
    if (className) line.className = className;
    line.textContent = text;
    shipFromSummaryContent.appendChild(line);
  };

  const renderShipFromSummary = () =>
  {
    if (!shipFromSummary) return;

    if (shipFromSummaryContent) shipFromSummaryContent.innerHTML = "";

    const selectedId = shipFromSelect?.value || "";
    if (selectedId !== CREATE_NEW_ADDRESS_VALUE)
    {
      lastShipFromSelection = selectedId;
    }

    if (selectedId === CREATE_NEW_ADDRESS_VALUE)
    {
      appendSummaryLine("Create a new Ship From address below.", "font-semibold text-gray-800");
      appendSummaryLine("Saved addresses will appear here when selected.", "text-xs text-gray-500 mt-1");
      editingShipFromId = null;
      editShipFromAddressButton?.classList.add("hidden");
      cancelEditShipFromAddressButton?.classList.add("hidden");
      return;
    }

    const isFallbackSelection = selectedId === "" || selectedId === null;
    const selectedAddress = shipFromAddresses.find((address) => String(address.id) === String(selectedId));

    editingShipFromId = null;
    editShipFromAddressButton?.classList.add("hidden");
    cancelEditShipFromAddressButton?.classList.add("hidden");

    if (selectedAddress)
    {
      if (selectedAddress.is_default)
      {
        appendSummaryLine("Default address", "text-xs font-semibold text-[#00a9ff] uppercase tracking-wide mb-1");
      }

      if (selectedAddress.nickname)
      {
        appendSummaryLine(selectedAddress.nickname, "font-semibold text-gray-800");
      }

      if (selectedAddress.name)
      {
        appendSummaryLine(selectedAddress.name, selectedAddress.nickname ? "text-sm text-gray-600" : "font-semibold text-gray-800");
      }

      if (selectedAddress.company)
      {
        appendSummaryLine(selectedAddress.company, "text-sm text-gray-600");
      }

      appendSummaryLine(selectedAddress.address_line1, "text-sm text-gray-700");

      if (selectedAddress.address_line2)
      {
        appendSummaryLine(selectedAddress.address_line2, "text-sm text-gray-700");
      }

      const cityLine = formatCityStatePostal(selectedAddress);
      if (cityLine)
      {
        appendSummaryLine(cityLine, "text-sm text-gray-700");
      }

      if (selectedAddress.country_code)
      {
        appendSummaryLine(selectedAddress.country_code.toUpperCase(), "text-xs text-gray-500 mt-1");
      }

      if (selectedAddress.phone)
      {
        appendSummaryLine(`Phone: ${ selectedAddress.phone }`, "text-xs text-gray-500 mt-1");
      }

      editingShipFromId = selectedAddress.id;
      editShipFromAddressButton?.classList.remove("hidden");

      return;
    }

    if (isFallbackSelection)
    {
      appendSummaryLine("Your account default address will be used automatically.", "text-sm text-gray-500");
      return;
    }

    appendSummaryLine("No saved addresses yet. Add one to reuse it here.", "text-sm text-gray-500");
  };

  const renderShipFromOptions = (selectedId = null) =>
  {
    if (!shipFromSelect) return;

    shipFromSelect.innerHTML = "";

    const fallbackOption = document.createElement("option");
    fallbackOption.value = "";
    fallbackOption.textContent = buildAddressLabel(fallbackShipFrom, { fallback: true });
    shipFromSelect.appendChild(fallbackOption);

    sortShipFromAddresses();

    shipFromAddresses.forEach((address) =>
    {
      const option = document.createElement("option");
      option.value = String(address.id);
      option.textContent = buildAddressLabel(address);
      shipFromSelect.appendChild(option);
    });

    const createNewOption = document.createElement("option");
    createNewOption.value = CREATE_NEW_ADDRESS_VALUE;
    createNewOption.textContent = "Create New Ship From Address";
    shipFromSelect.appendChild(createNewOption);

    let targetValue = "";

    if (selectedId === CREATE_NEW_ADDRESS_VALUE)
    {
      targetValue = CREATE_NEW_ADDRESS_VALUE;
    } else if (selectedId)
    {
      targetValue = String(selectedId);
    } else if (shipFromAddresses.length)
    {
      const defaultAddress = shipFromAddresses.find((address) => address.is_default);
      targetValue = defaultAddress ? String(defaultAddress.id) : String(shipFromAddresses[0].id);
    }

    shipFromSelect.value = targetValue;
    updateShipFromSelectionState({ scroll: false });
  };

  const showShipFromForm = ({ scroll = true } = {}) =>
  {
    if (!shipFromFormContainer) return;
    shipFromFormContainer.classList.remove("hidden");
    if (scroll)
    {
      shipFromFormContainer.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  };

  const hideShipFromForm = () =>
  {
    if (!shipFromFormContainer) return;
    shipFromFormContainer.classList.add("hidden");
    setShipFromFormError("");
  };

  const populateShipFromForm = (address) =>
  {
    getShipFromFields().forEach((input) =>
    {
      const field = input.dataset.shipFromField;
      if (!field) return;

      if (input.type === "checkbox")
      {
        if (field === "is_residential")
        {
          input.checked = Boolean(address?.is_residential);
        } else if (field === "make_default")
        {
          input.checked = Boolean(address?.is_default);
        } else
        {
          input.checked = Boolean(address?.[field]);
        }
      } else
      {
        if (field === "country_code")
        {
          input.value = address?.country_code || "US";
        } else
        {
          input.value = address?.[field] ?? "";
        }
      }
    });
  };

  function updateShipFromSelectionState({ scroll = false } = {})
  {
    const currentValue = shipFromSelect?.value || "";

    if (currentValue !== CREATE_NEW_ADDRESS_VALUE)
    {
      lastShipFromSelection = currentValue;
    }

    renderShipFromSummary();

    if (currentValue === CREATE_NEW_ADDRESS_VALUE)
    {
      clearShipFromForm();
      showShipFromForm({ scroll });
    } else
    {
      hideShipFromForm();
    }
  }

  const clearShipFromForm = () =>
  {
    getShipFromFields().forEach((input) =>
    {
      const field = input.dataset.shipFromField;
      if (input.type === "checkbox")
      {
        input.checked = false;
      } else if (field === "country_code")
      {
        input.value = "US";
      } else
      {
        input.value = "";
      }
    });
    editingShipFromId = null;
    editShipFromAddressButton?.classList.add("hidden");
    cancelEditShipFromAddressButton?.classList.add("hidden");
    if (saveShipFromAddressButton?.dataset.defaultText)
    {
      saveShipFromAddressButton.textContent = saveShipFromAddressButton.dataset.defaultText;
    }
    setShipFromFormError("");
  };

  const collectShipFromFormData = () =>
  {
    const data = {};

    getShipFromFields().forEach((input) =>
    {
      const key = input.dataset.shipFromField;
      if (!key) return;

      if (input.type === "checkbox")
      {
        data[key] = Boolean(input.checked);
      } else
      {
        data[key] = input.value?.toString().trim() || "";
      }
    });

    data.country_code = (data.country_code || "US").toUpperCase();

    return data;
  };

  const validateShipFromFormData = (data) =>
  {
    const requiredFields = {
      name: "Contact name is required.",
      address_line1: "Address line 1 is required.",
      city: "City is required.",
      state: "State or province is required.",
      postal_code: "Postal code is required.",
    };

    for (const [field, message] of Object.entries(requiredFields))
    {
      if (!data[field])
      {
        return message;
      }
    }

    if (!data.country_code || data.country_code.length !== 2)
    {
      return "Country code must be a 2-letter value.";
    }

    return null;
  };

  const setShipFromFormError = (message) =>
  {
    if (!shipFromFormError) return;

    if (!message)
    {
      shipFromFormError.textContent = "";
      shipFromFormError.classList.add("hidden");
      return;
    }

    shipFromFormError.textContent = message;
    shipFromFormError.classList.remove("hidden");
  };

  const saveShipFromAddress = async () =>
  {
    if (isSavingShipFrom) return;

    const payload = collectShipFromFormData();
    const validationError = validateShipFromFormData(payload);

    if (validationError)
    {
      setShipFromFormError(validationError);
      return;
    }

    setShipFromFormError("");
    isSavingShipFrom = true;

    if (saveShipFromAddressButton)
    {
      saveShipFromAddressButton.disabled = true;
      saveShipFromAddressButton.classList.add("opacity-60", "cursor-not-allowed");
    }

    try
    {
      const isEditing = Boolean(editingShipFromId);
      const response = await fetch(isEditing ? `/api/ship-from-addresses/${ editingShipFromId }` : "/api/ship-from-addresses", {
        method: isEditing ? "PATCH" : "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        credentials: "same-origin",
        body: JSON.stringify(payload),
      });

      const responseBody = await response.json().catch(() => null);

      if (!response.ok)
      {
        const errors = [];

        if (responseBody?.errors)
        {
          Object.values(responseBody.errors).forEach((value) =>
          {
            if (Array.isArray(value))
            {
              value.forEach((message) => errors.push(message));
            } else if (typeof value === "string")
            {
              errors.push(value);
            }
          });
        }

        if (responseBody?.message) errors.push(responseBody.message);

        throw new Error(errors[0] || "Unable to save address.");
      }

      const savedAddress = responseBody?.data;
      if (!savedAddress)
      {
        throw new Error("Unexpected response while saving address.");
      }

      savedAddress.country_code = (savedAddress.country_code || "US").toUpperCase();

      if (savedAddress.is_default)
      {
        shipFromAddresses = shipFromAddresses.map((address) => ({
          ...address,
          is_default: address.id === savedAddress.id,
        }));
      }

      const existingIndex = shipFromAddresses.findIndex((address) => address.id === savedAddress.id);

      if (existingIndex >= 0)
      {
        shipFromAddresses.splice(existingIndex, 1, savedAddress);
      } else
      {
        shipFromAddresses.push(savedAddress);
      }

      hideShipFromForm();
      clearShipFromForm();
      renderShipFromOptions(savedAddress.id);
      setShipFromFormError("");
    } catch (error)
    {
      setShipFromFormError(error.message || "Unable to save address.");
    } finally
    {
      isSavingShipFrom = false;
      if (saveShipFromAddressButton)
      {
        saveShipFromAddressButton.disabled = false;
        saveShipFromAddressButton.classList.remove("opacity-60", "cursor-not-allowed");
      }
    }
  };

  const loadShipFromAddresses = async () =>
  {
    if (!shipFromSelect) return;

    try
    {
      const response = await fetch("/api/ship-from-addresses", {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
        credentials: "same-origin",
      });

      if (!response.ok)
      {
        throw new Error("Unable to load saved addresses.");
      }

      const data = await response.json();
      shipFromAddresses = Array.isArray(data?.data) ? data.data.map((address) => ({
        ...address,
        country_code: (address.country_code || "US").toUpperCase(),
      })) : [];
      fallbackShipFrom = data?.fallback || fallbackShipFrom;

      renderShipFromOptions(data?.default_address_id ?? null);
    } catch (error)
    {
      shipFromAddresses = [];
      renderShipFromOptions(null);

      if (shipFromSummaryContent)
      {
        shipFromSummaryContent.innerHTML = "";
        appendSummaryLine(error.message || "Unable to load saved addresses. The default account address will be used.", "text-sm text-gray-500");
      }
      editShipFromAddressButton?.classList.add("hidden");
      cancelEditShipFromAddressButton?.classList.add("hidden");
    }
  };

  if (shipFromSelect)
  {
    shipFromSelect.addEventListener("change", () =>
    {
      updateShipFromSelectionState({ scroll: true });
    });
  }

  if (cancelShipFromAddressButton)
  {
    cancelShipFromAddressButton.addEventListener("click", () =>
    {
      clearShipFromForm();
      if (shipFromSelect)
      {
        shipFromSelect.value = lastShipFromSelection || "";
      }

      updateShipFromSelectionState({ scroll: false });
    });
  }

  if (editShipFromAddressButton)
  {
    editShipFromAddressButton.addEventListener("click", () =>
    {
      const selectedId = shipFromSelect?.value || "";
      if (!selectedId) return;
      const address = shipFromAddresses.find((entry) => String(entry.id) === String(selectedId));
      if (!address) return;

      editingShipFromId = address.id;
      populateShipFromForm(address);
      setShipFromFormError("");
      if (saveShipFromAddressButton)
      {
        saveShipFromAddressButton.textContent = "Update Address";
      }
      cancelEditShipFromAddressButton?.classList.remove("hidden");
      editShipFromAddressButton.classList.add("hidden");
      showShipFromForm({ scroll: true });
    });
  }

  if (cancelEditShipFromAddressButton)
  {
    cancelEditShipFromAddressButton.addEventListener("click", () =>
    {
      editingShipFromId = null;
      clearShipFromForm();
      hideShipFromForm();
      updateShipFromSelectionState({ scroll: false });
    });
  }

  if (saveShipFromAddressButton)
  {
    saveShipFromAddressButton.addEventListener("click", saveShipFromAddress);
  }

  clearShipFromForm();
  loadShipFromAddresses();

  const setDimensionInputsVisibility = (visible) =>
  {
    if (!dimensionSection) return;

    if (visible)
    {
      dimensionSection.classList.remove("hidden");
      dimensionInputs.forEach((input) =>
      {
        input.disabled = false;
      });
    } else
    {
      dimensionSection.classList.add("hidden");
      dimensionInputs.forEach((input) =>
      {
        input.disabled = true;
      });
    }
  };

  const iconClassForPackage = (pkg) =>
  {
    const label = `${ pkg?.name ?? "" } ${ pkg?.package_code ?? "" }`.toLowerCase();

    if (label.includes("envelope") || label.includes("letter")) return "fa-solid fa-envelope";
    if (label.includes("pak") || label.includes("pouch")) return "fa-solid fa-box";
    if (label.includes("tube") || label.includes("roll")) return "fa-solid fa-cube";
    if (label.includes("crate") || label.includes("freight")) return "fa-solid fa-boxes";

    return "fa-solid fa-box-open";
  };

  const packageRequiresDimensions = (pkg) =>
  {
    const code = (pkg?.package_code || "").toLowerCase();
    if (!code) return true;

    const customKeywords = ["package", "custom", "your_packaging", "own_packaging"];

    return customKeywords.some((keyword) => code === keyword || code.includes(`${ keyword }`));
  };


  const formatPackageOptionLabel = (entry) =>
  {
    const parts = [];
    const name = entry.packageName || entry.packageCode || "Package";
    const carrierName = entry.carrierName || "Carrier";
    parts.push(name);
    parts.push(`- ${ carrierName }`);

    return parts.join(" ");
  };

  const updatePackageHelp = (entry) =>
  {
    if (!packageHelp) return;

    if (!packageEntries.length)
    {
      packageHelp.textContent = "No packages are available right now. Try refreshing later.";
      return;
    }

    if (!entry)
    {
      packageHelp.textContent = "Select a package to continue.";
      return;
    }

    if (entry.requiresDimensions)
    {
      if (entry.isCustom)
      {
        packageHelp.textContent = "Enter the package length, width, and height for your custom packaging.";
      } else
      {
        packageHelp.textContent = "This package requires you to provide the length, width, and height.";
      }
      return;
    }

    if (entry.presetDimensions)
    {
      const { length, width, height } = entry.presetDimensions;
      packageHelp.textContent = `Preset package selected (${ length }" x ${ width }" x ${ height }")`;
      return;
    }

    packageHelp.textContent = "Preset package selected.";
  };

  const setSelectedPackage = (packageKey, { skipDropdownUpdate = false } = {}) =>
  {
    selectedPackageKey = packageKey || "";
    const entry = selectedPackageKey ? packagesByKey.get(selectedPackageKey) || null : null;

    if (!entry)
    {
      selectedCarrier = null;
      selectedCarrierId = null;
      selectedService = null;
      selectedServiceCode = null;
      selectedPackage = null;
      selectedPackageCode = null;
      selectedPresetDimensions = null;
      selectedPackageRequiresDimensions = false;
      setDimensionInputsVisibility(false);

      if (!skipDropdownUpdate && packageSelect)
      {
        packageSelect.value = "";
      }

      updatePackageHelp(null);
      return;
    }

    selectedCarrier = entry.carrier;
    selectedCarrierId = entry.carrier?.carrier_id || null;
    selectedService = entry.service || null;
    selectedServiceCode = entry.service?.service_code || null;
    selectedPackage = entry.package || null;
    selectedPackageCode = entry.package?.package_code || null;
    selectedPresetDimensions = entry.presetDimensions || null;
    selectedPackageRequiresDimensions = Boolean(entry.requiresDimensions);

    if (selectedPackageRequiresDimensions)
    {
      setDimensionInputsVisibility(true);
    } else
    {
      setDimensionInputsVisibility(false);
    }

    if (!skipDropdownUpdate && packageSelect)
    {
      packageSelect.value = entry.key;
    }

    updatePackageHelp(entry);
  };

  const renderPackageOptions = () =>
  {
    if (!packageSelect)
    {
      updatePackageHelp(null);
      return;
    }

    packagesByKey.clear();
    packageSelect.innerHTML = "";

    const hasPackages = packageEntries.length > 0;
    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = hasPackages ? "Select a package" : "No packages available";
    placeholder.disabled = hasPackages;
    placeholder.selected = true;
    packageSelect.appendChild(placeholder);

    packageEntries.forEach((entry) =>
    {
      packagesByKey.set(entry.key, entry);
      const option = document.createElement("option");
      option.value = entry.key;
      option.textContent = formatPackageOptionLabel(entry);
      packageSelect.appendChild(option);
    });

    if (hasPackages && selectedPackageKey && packagesByKey.has(selectedPackageKey))
    {
      packageSelect.value = selectedPackageKey;
      placeholder.selected = false;
    } else
    {
      selectedPackageKey = "";
      placeholder.selected = true;
    }

    if (selectedPackageKey && packagesByKey.has(selectedPackageKey))
    {
      setSelectedPackage(selectedPackageKey, { skipDropdownUpdate: true });
    } else
    {
      setSelectedPackage("", { skipDropdownUpdate: true });
    }
  };

  packageSelect?.addEventListener("change", (event) =>
  {
    const key = event.target.value || "";
    setSelectedPackage(key, { skipDropdownUpdate: true });
  });

  const fetchCarriers = async () =>
  {
    if (packageSelect)
    {
      packageSelect.innerHTML = "";
      const option = document.createElement("option");
      option.value = "";
      option.disabled = true;
      option.selected = true;
      option.textContent = "Loading packages...";
      packageSelect.appendChild(option);
    }

    packageEntries = [];
    packagesByKey.clear();
    carriersById.clear();
    selectedPackageKey = "";

    try
    {
      const response = await fetch("/api/carriers?refresh=1", {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
        credentials: "same-origin",
      });

      if (!response.ok)
      {
        throw new Error("Failed to load carriers.");
      }

      const data = await response.json();
      carriers = Array.isArray(data.carriers) ? data.carriers : [];

      const seenKeys = new Set();

      carriers.forEach((carrier) =>
      {
        if (!carrier?.carrier_id) return;
        carriersById.set(carrier.carrier_id, carrier);

        const packages = Array.isArray(carrier.packages) ? carrier.packages : [];
        const services = Array.isArray(carrier.services) ? carrier.services : [];

        const defaultService = services.find((service) => service?.service_code && service?.domestic)
          || services.find((service) => service?.service_code) || null;
        if (!defaultService?.service_code) return;

        const carrierName = carrier.friendly_name || carrier.nickname || carrier.carrier_code || "Carrier";

        let carrierHasPackages = false;

        packages.forEach((pkg) =>
        {
          if (!pkg?.package_code) return;

          const key = `${ carrier.carrier_id }::${ defaultService.service_code }::${ pkg.package_code }`;
          if (seenKeys.has(key)) return;
          seenKeys.add(key);
          const presetDimensions = extractDimensions(pkg);
          const entry = {
            key,
            carrier,
            service: defaultService,
            package: pkg,
            packageName: pkg.name || pkg.package_code,
            packageCode: pkg.package_code,
            carrierName,
            serviceName: defaultService.name || defaultService.service_code,
            requiresDimensions: packageRequiresDimensions(pkg),
            presetDimensions,
            isCustom: false,
          };

          packageEntries.push(entry);
          carrierHasPackages = true;
        });

        const customKey = `${ carrier.carrier_id }::${ defaultService.service_code }::custom`;
        if (!seenKeys.has(customKey))
        {
          seenKeys.add(customKey);
          packageEntries.push({
            key: customKey,
            carrier,
            service: defaultService,
            package: null,
            packageName: carrierHasPackages ? "Custom package" : `${ carrierName } custom package`,
            packageCode: null,
            carrierName,
            serviceName: defaultService.name || defaultService.service_code,
            requiresDimensions: true,
            presetDimensions: null,
            isCustom: true,
          });
        }
      });

      packageEntries.sort((a, b) =>
      {
        const nameA = (a.packageName || "").toLowerCase();
        const nameB = (b.packageName || "").toLowerCase();
        if (nameA !== nameB) return nameA.localeCompare(nameB);

        return (a.carrierName || "").toLowerCase().localeCompare((b.carrierName || "").toLowerCase());
      });

      renderPackageOptions();
    }
    catch (error)
    {
      carriers = [];
      carriersById.clear();
      packageEntries = [];
      renderPackageOptions();

      if (packageHelp)
      {
        packageHelp.textContent = error?.message || "Unable to load packages right now.";
      }
    }
  };

  const formatCurrency = (amount, currency) =>
  {
    const safeCurrency = (currency || window.appConfig?.currencyFallback || "USD").toUpperCase();
    try
    {
      return new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: safeCurrency,
      }).format(amount);
    } catch (error)
    {
      return `${ safeCurrency } ${ amount.toFixed(2) }`;
    }
  };

  const clearAlerts = () =>
  {
    rateErrors.classList.add("hidden");
    rateErrors.textContent = "";
    rateSuccess.classList.add("hidden");
    rateSuccess.textContent = "";
    paymentError?.classList.add("hidden");
    if (paymentError) paymentError.textContent = "";
  };

  const setSubmitting = (isSubmitting) =>
  {
    if (!submitButton) return;

    submitButton.disabled = Boolean(isSubmitting);
    submitButton.classList.toggle("opacity-60", Boolean(isSubmitting));
    submitButton.classList.toggle("cursor-not-allowed", Boolean(isSubmitting));
    submitButton.setAttribute("aria-busy", isSubmitting ? "true" : "false");

    if (submitSpinner)
    {
      submitSpinner.classList.toggle("hidden", !isSubmitting);
    }

    if (submitButtonText)
    {
      const defaultText = submitButtonText.dataset.defaultText || submitButtonText.textContent;
      if (!submitButtonText.dataset.defaultText)
      {
        submitButtonText.dataset.defaultText = defaultText;
      }

      submitButtonText.textContent = isSubmitting ? "Requesting Rates..." : submitButtonText.dataset.defaultText;
    }
  };

  const showError = (message) =>
  {
    rateErrors.textContent = message;
    rateErrors.classList.remove("hidden");
  };

  const showSuccess = (message) =>
  {
    rateSuccess.innerHTML = message;
    rateSuccess.classList.remove("hidden");
    try
    {
      rateSuccess.scrollIntoView({
        behavior: "smooth",
        block: "start",
      });
      rateSuccess.focus?.();
    } catch (error)
    {
      rateSuccess.focus?.();
    }
  };

  const resetPaymentSection = () =>
  {
    paymentSection?.classList.add("hidden");
    confirmPaymentButton.disabled = false;
    paymentSummary.textContent = "";
    if (paymentElement)
    {
      paymentElement.destroy();
      paymentElement = null;
    }
    elements = null;
    selectedRate = null;
    paymentIntentId = null;
    paymentIntentStatus = null;
    paymentElementContainer.innerHTML = "";
  };

  cancelPaymentButton?.addEventListener("click", () =>
  {
    resetPaymentSection();
  });

  const buildPayload = () =>
  {
    const formData = new FormData(rateForm);

    const getFieldValue = (key) =>
    {
      const value = formData.get(key);
      return typeof value === "string" ? value.trim() : "";
    };

    if (!selectedServiceCode || !selectedCarrierId || !selectedCarrier)
    {
      throw new Error("Select a package before requesting rates.");
    }

    if (!selectedPackageCode && !selectedPackageRequiresDimensions)
    {
      throw new Error("Select a package before requesting rates.");
    }

    const poundsRaw = parseFloat(formData.get("package_weight_pounds") ?? "0");
    const ouncesRaw = parseFloat(formData.get("package_weight_ounces") ?? "0");
    const pounds = Number.isFinite(poundsRaw) ? poundsRaw : 0;
    const ounces = Number.isFinite(ouncesRaw) ? ouncesRaw : 0;
    const totalOunces = pounds * 16 + ounces;

    if (!Number.isFinite(totalOunces) || totalOunces < MIN_WEIGHT_OUNCES)
    {
      throw new Error("Enter a package weight greater than 0.");
    }

    const packageType = selectedPackageRequiresDimensions ? "custom" : "preset";

    const packagePayload = {
      type: packageType,
      weight_lb: Number(pounds.toFixed(2)),
      weight_oz: Number(ounces.toFixed(2)),
    };

    if (packageType === "custom")
    {
      const length = parseFloat(getFieldValue("package_length") || "0");
      const width = parseFloat(getFieldValue("package_width") || "0");
      const height = parseFloat(getFieldValue("package_height") || "0");

      if (Number.isNaN(length) || length <= 0 || Number.isNaN(width) || width <= 0 || Number.isNaN(height) || height <= 0)
      {
        throw new Error("Enter length, width, and height for custom packages.");
      }

      packagePayload.length_in = Number(length.toFixed(2));
      packagePayload.width_in = Number(width.toFixed(2));
      packagePayload.height_in = Number(height.toFixed(2));
      if (selectedPackageCode)
      {
        packagePayload.package_code = selectedPackageCode;
      }
    } else
    {
      if (!selectedPackageCode)
      {
        throw new Error("Select a package before requesting rates.");
      }

      packagePayload.package_code = selectedPackageCode;
      const presetDims = selectedPresetDimensions;
      if (presetDims && presetDims.length && presetDims.width && presetDims.height)
      {
        packagePayload.length_in = Number(presetDims.length.toFixed(2));
        packagePayload.width_in = Number(presetDims.width.toFixed(2));
        packagePayload.height_in = Number(presetDims.height.toFixed(2));
      }
    }

    const countryCodeRaw = getFieldValue("to_country_code") || "US";
    const countryCode = countryCodeRaw.toUpperCase();

    if (!countryCode)
    {
      throw new Error("Select a destination country.");
    }

    const toPostalRaw = getFieldValue("to_postal_code");
    const requiresPostal = countriesRequiringPostalCode.has(countryCode);
    let toPostal = toPostalRaw;

    if (requiresPostal && !toPostal)
    {
      throw new Error("Enter a postal code for United States or Canada.");
    }

    if (countryCode === "US" && toPostal)
    {
      const zipPattern = /^\d{5}(-\d{4})?$/;
      if (!zipPattern.test(toPostal))
      {
        throw new Error("Enter a valid US ZIP code.");
      }
    }

    if (countryCode === "CA" && toPostal)
    {
      const caPattern = /^[A-Z]\d[A-Z]\s?\d[A-Z]\d$/i;
      if (!caPattern.test(toPostal))
      {
        throw new Error("Enter a valid Canadian postal code.");
      }
      toPostal = toPostal.toUpperCase().replace(/\s+/g, "");
    }

    if (!toPostal)
    {
      toPostal = null;
    }

    const toName = getFieldValue("to_name");
    const toPhone = getFieldValue("to_phone");
    const toEmail = getFieldValue("to_email");
    const toCompany = getFieldValue("to_company");
    const toAddress1 = getFieldValue("to_address1");
    const toAddress2 = getFieldValue("to_address2");
    const toCity = getFieldValue("to_city");
    const toStateRaw = getFieldValue("to_state");
    const toState = toStateRaw ? toStateRaw.toUpperCase() : null;

    const payload = {
      to_address: {
        name: toName || null,
        company: toCompany || null,
        address1: toAddress1 || null,
        address2: toAddress2 || null,
        city: toCity || null,
        state: toState || null,
        postal_code: toPostal,
        country_code: countryCode,
        phone: toPhone || null,
        email: toEmail || null,
      },
      package: packagePayload,
    };

    const shipFromId = formData.get("ship_from_address_id");

    if (shipFromId)
    {
      const parsedId = parseInt(shipFromId.toString(), 10);
      if (!Number.isNaN(parsedId))
      {
        payload.ship_from_address_id = parsedId;
      }
    }

    if (!selectedCarrier.carrier_id)
    {
      throw new Error("Selected carrier is missing a carrier ID.");
    }

    payload.rate_options = {
      carrier_ids: [selectedCarrier.carrier_id],
      service_codes: [selectedServiceCode],
    };

    payload.selected = {
      carrier_id: selectedCarrier.carrier_id,
      carrier_code: selectedCarrier.carrier_code || null,
      service_code: selectedServiceCode,
      package_code: selectedPackageCode || null,
    };

    const insurance = formData.get("insurance");
    if (insurance)
    {
      payload.insurance = parseFloat(insurance);
    }

    const shipDate = formData.get("ship_date");
    if (shipDate)
    {
      payload.ship_date = shipDate;
    }

    if (referenceToggle?.checked && referenceInputs.length)
    {
      const references = {};

      referenceInputs.forEach((input, index) =>
      {
        const value = input.value?.toString().trim();
        if (value)
        {
          references[`reference_${ index + 1 }`] = value;
        }
      });

      if (Object.keys(references).length)
      {
        payload.references = references;
      }
    }

    return payload;
  };

  const requestRates = async () =>
  {
    setSubmitting(true);
    try
    {
      clearAlerts();
      rateResults.innerHTML = `<div class="text-sm text-gray-500">Loading rate options...</div>`;

      const payload = buildPayload();

      const response = await fetch("/api/rates/quote", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify(payload),
      });

      const data = await response.json();

      if (!response.ok)
      {
        const message =
          (Array.isArray(data?.messages) && data.messages[0]) ||
          (data?.message) ||
          "Unable to retrieve rates. Please review the details and try again.";
        rateResults.innerHTML = "";
        throw new Error(message);
      }

      shipmentId = data.shipment_id;
      renderRates(data.results || [], data.currency || window.appConfig?.currencyFallback || "USD");

      if ((data.results || []).length === 0)
      {
        rateResults.innerHTML = `<div class="rounded-md border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-700">No rates were returned for the provided shipment details.</div>`;
      }
    } catch (error)
    {
      showError(error.message);
      rateResults.innerHTML = "";
    } finally
    {
      setSubmitting(false);
    }
  };

  const renderRates = (rates, currency) =>
  {
    selectedRateKey = null;
    ratesMap = new Map();
    rateResults.innerHTML = "";
    lastRatesCurrency = currency || window.appConfig?.currencyFallback || "USD";

    rates.forEach((rate, index) =>
    {
      if (!rate) return;

      const rateKey = rate.rate_id
        || `${ rate.carrier_code || rate.carrier_name || 'carrier' }-${ rate.service_code || `service-${ index }` }-${ index }`;

      ratesMap.set(rateKey, rate);

      const card = document.createElement("div");
      card.className = "rate-card rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition";
      card.dataset.rateKey = rateKey;

      const deliveryLines = [];
      if (rate.delivery_days)
      {
        deliveryLines.push(`${ rate.delivery_days } day(s)`);
      }
      if (rate.eta)
      {
        try
        {
          const etaDate = new Date(rate.eta);
          if (!Number.isNaN(etaDate.getTime()))
          {
            deliveryLines.push(`ETA ${ etaDate.toLocaleDateString() }`);
          }
        } catch (error)
        {
          // Ignore parse errors
        }
      }

      const hasRateId = Boolean(rate.rate_id);
      const purchaseButtonMarkup = `
            <button
              type="button"
              class="select-rate-btn mt-3 inline-flex items-center justify-center rounded-md bg-[#00a9ff] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0086ff]"
              data-rate-key="${ rateKey }"
            >
              ${ hasRateId ? "Select Rate" : "Select Rate" }
            </button>
          `;
      const purchaseHint = hasRateId ? "" : `<p class="text-[11px] text-gray-500 mt-1">Rate ID will be confirmed during checkout.</p>`;

      card.innerHTML = `
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">${ rate.carrier_name || "Carrier" }</h3>
            <p class="text-sm text-gray-600">${ rate.service_name || rate.service_code || "Service" }</p>
            ${ deliveryLines.length > 0 ? `<p class="text-xs text-gray-500 mt-1">${ deliveryLines.join(" • ") }</p>` : "" }
          </div>
          <div class="text-right">
            <p class="text-2xl font-bold text-gray-900">${ formatCurrency(rate.display_price, currency) }</p>
            ${ purchaseButtonMarkup }
            ${ purchaseHint }
          </div>
        </div>
      `;

      const rawDetails = document.createElement("details");
      rawDetails.className = "mt-3 text-xs text-gray-500";
      const summary = document.createElement("summary");
      summary.className = "cursor-pointer text-[#00a9ff]";
      summary.textContent = "View raw response";
      const pre = document.createElement("pre");
      pre.className = "mt-2 whitespace-pre-wrap break-words bg-gray-50 border border-gray-200 rounded p-3";
      pre.textContent = JSON.stringify(rate, null, 2);

      rawDetails.appendChild(summary);
      rawDetails.appendChild(pre);

      card.appendChild(rawDetails);

      rateResults.appendChild(card);
    });

    attachRateListeners();
    updateRateSelectionHighlight();
    updateRateButtonStates();
  };

  const attachRateListeners = () =>
  {
    document.querySelectorAll(".select-rate-btn").forEach((button) =>
    {
      button.addEventListener("click", async (event) =>
      {
        event.preventDefault();
        const key = event.currentTarget.getAttribute("data-rate-key");

        await submitRateSelection(key, event.currentTarget);
      });
    });
  };

  const updateRateSelectionHighlight = () =>
  {
    document.querySelectorAll(".rate-card").forEach((card) =>
    {
      const key = card.dataset.rateKey;

      if (key && key === selectedRateKey)
      {
        card.classList.add("border-[#00a9ff]", "ring", "ring-[#00a9ff]/40");
      } else
      {
        card.classList.remove("border-[#00a9ff]", "ring", "ring-[#00a9ff]/40");
      }
    });
  };

  const submitRateSelection = async (rateKey, button) =>
  {
    const rate = rateKey ? ratesMap.get(rateKey) : null;

    if (!rate)
    {
      showError("Unable to locate the selected rate.");
      return;
    }

    if (!shipmentId)
    {
      showError("Please request rates again before selecting a rate.");
      return;
    }

    const payload = {
      rate_id: rate.rate_id || null,
      carrier_name: rate.carrier_name || rate.carrier_code || "",
      service_code: rate.service_code || "",
      service_name: rate.service_name || rate.service_code || "",
      delivery_days: rate.delivery_days ?? null,
      eta: rate.eta ?? null,
      currency: rate.currency || lastRatesCurrency,
      base_price: rate.base_price,
      display_price: rate.display_price,
      margin_percent: rate.margin_percent ?? null,
      raw_rate: rate,
    };

    if (button)
    {
      button.disabled = true;
      button.classList.add("opacity-60", "cursor-not-allowed");
    }

    try
    {
      const response = await fetch(`/api/shipments/${ shipmentId }/select-rate`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify(payload),
      });

      const data = await response.json();

      if (!response.ok)
      {
        const message =
          (Array.isArray(data?.messages) && data.messages[0]) ||
          data?.message ||
          "Unable to save the selected rate.";
        throw new Error(message);
      }

      if (data?.selected_rate_id)
      {
        rate.rate_id = data.selected_rate_id;
      }

      selectedRateKey = rateKey;
      selectedRate = rate;
      updateRateSelectionHighlight();
      updateRateButtonStates();
      showSuccess("Rate selected. Continue to payment when you're ready.");
      await openPaymentSection(rate);
    } catch (error)
    {
      showError(error.message || "Failed to save the selected rate.");
    } finally
    {
      if (button)
      {
        button.disabled = false;
        button.classList.remove("opacity-60", "cursor-not-allowed");
      }
    }
  };

  const updateRateButtonStates = () =>
  {
    document.querySelectorAll(".select-rate-btn").forEach((btn) =>
    {
      const key = btn.getAttribute("data-rate-key");

      if (key && key === selectedRateKey)
      {
        btn.disabled = true;
        btn.classList.add("bg-[#2ca200]", "hover:bg-[#2ca200]", "cursor-default");
        btn.classList.remove("bg-[#00a9ff]", "hover:bg-[#0086ff]", "cursor-not-allowed", "opacity-60");
        btn.textContent = "Selected";
      } else
      {
        btn.disabled = false;
        btn.classList.remove("bg-[#2ca200]", "hover:bg-[#2ca200]", "cursor-default", "opacity-60");
        btn.classList.add("bg-[#00a9ff]", "hover:bg-[#0086ff]");
        btn.textContent = "Select Rate";
      }
    });
  };

  const ensureStripeInstance = () =>
  {
    if (!stripeInstance)
    {
      if (!stripePublicKey)
      {
        throw new Error("Stripe publishable key is missing. Please contact support.");
      }

      if (typeof window.Stripe !== "function")
      {
        throw new Error("Stripe.js failed to load. Refresh the page and try again.");
      }

      stripeInstance = window.Stripe(stripePublicKey);
    }
  };

  const openPaymentSection = async (rate) =>
  {
    try
    {
      clearAlerts();
      ensureStripeInstance();

      const activeRate = rate || selectedRate;

      if (!activeRate)
      {
        showError("Select a rate before continuing to payment.");
        return;
      }

      confirmPaymentButton.disabled = true;
      paymentSummary.textContent = "Preparing secure checkout...";
      paymentSection.classList.remove("hidden");

      const response = await fetch(`/api/shipments/${ shipmentId }/payment-intent`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify({}),
      });

      const data = await response.json();

      if (!response.ok)
      {
        throw new Error(
          (Array.isArray(data?.messages) && data.messages[0]) ||
            data?.message ||
            "Unable to create payment intent. Please try again."
        );
      }

      selectedRate = activeRate;
      paymentIntentId = data.payment_intent_id;
      paymentIntentStatus = "requires_confirmation";

      if (paymentElement)
      {
        paymentElement.destroy();
        paymentElement = null;
      }

      elements = stripeInstance.elements({ clientSecret: data.client_secret });
      paymentElement = elements.create("payment");
      paymentElement.mount(paymentElementContainer);

      paymentSummary.textContent = `You are purchasing ${ activeRate.service_name || activeRate.service_code } with ${ activeRate.carrier_name || "the selected carrier" } for ${ formatCurrency(activeRate.display_price, activeRate.currency || data.currency) }.`;
      confirmPaymentButton.disabled = false;

      if (paymentSection)
      {
        paymentSection.scrollIntoView({
          behavior: "smooth",
          block: "start",
        });
      }
    } catch (error)
    {
      showError(error.message);
      resetPaymentSection();
    }
  };

  const finalizePurchase = async (intentId) =>
  {
    if (!selectedRate || !shipmentId)
    {
      showError("Unable to finalize purchase. Please request rates again.");
      return;
    }

    confirmPaymentButton.disabled = true;

    try
    {
      const response = await fetch(`/api/shipments/${ shipmentId }/purchase`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": csrfToken,
        },
        body: JSON.stringify({
          payment_intent_id: intentId,
          rate_id: selectedRate.rate_id,
          label_format: "pdf",
        }),
      });

      const data = await response.json();

      if (!response.ok)
      {
        throw new Error(
          (Array.isArray(data?.messages) && data.messages[0]) ||
            data?.message ||
            "Payment succeeded but we were unable to create the label. Please contact support."
        );
      }

      resetPaymentSection();

      const link = data.label_download_url
        ? `<a href="${ data.label_download_url }" target="_blank" rel="noopener" class="underline">Download your label</a>`
        : "";

      const tracking = data.tracking_number ? ` Tracking Number: ${ data.tracking_number }.` : "";

      showSuccess(`Label purchased successfully.${ tracking } ${ link }`);
    } catch (error)
    {
      confirmPaymentButton.disabled = false;
      paymentError.textContent = error.message;
      paymentError.classList.remove("hidden");
    }
  };

  confirmPaymentButton?.addEventListener("click", async () =>
  {
    if (!stripeInstance || !elements)
    {
      showError("Stripe is not ready. Please refresh the page and try again.");
      return;
    }

    if (paymentIntentStatus === "succeeded" && paymentIntentId)
    {
      await finalizePurchase(paymentIntentId);
      return;
    }

    paymentError.classList.add("hidden");
    paymentError.textContent = "";
    confirmPaymentButton.disabled = true;

    const { error, paymentIntent } = await stripeInstance.confirmPayment({
      elements,
      redirect: "if_required",
    });

    if (error)
    {
      const intentIdFromError = error.payment_intent?.id || paymentIntentId;
      const intentStatusFromError = error.payment_intent?.status || null;
      const alreadySucceeded =
        error.code === "payment_intent_unexpected_state" ||
        intentStatusFromError === "succeeded";

      if (alreadySucceeded && intentIdFromError)
      {
        paymentIntentId = intentIdFromError;
        paymentIntentStatus = "succeeded";
        paymentError.classList.add("hidden");
        paymentError.textContent = "";
        await finalizePurchase(intentIdFromError);
        return;
      }

      paymentError.textContent = error.message || "Unable to complete payment. Please try again.";
      paymentError.classList.remove("hidden");
      confirmPaymentButton.disabled = false;
      return;
    }

    const intentId = paymentIntent?.id || paymentIntentId;
    if (paymentIntent?.status)
    {
      paymentIntentStatus = paymentIntent.status;
    } else if (intentId)
    {
      paymentIntentStatus = "succeeded";
    }
    await finalizePurchase(intentId);
  });

  rateForm.addEventListener("submit", async (event) =>
  {
    event.preventDefault();
    resetPaymentSection();
    await requestRates();
  });

  fetchCarriers();
});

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
  const extractDimensions = (pkg) =>
  {
    if (!pkg || typeof pkg !== "object") return null;

    const dims = pkg.inner_dimensions || pkg.dimensions || null;
    if (!dims) return null;

    const length = parseFloat(dims.length ?? dims.length_in ?? dims.inner_length ?? "0");
    const width = parseFloat(dims.width ?? dims.width_in ?? dims.inner_width ?? "0");
    const height = parseFloat(dims.height ?? dims.height_in ?? dims.inner_height ?? "0");

    if (!Number.isFinite(length) || !Number.isFinite(width) || !Number.isFinite(height))
    {
      return null;
    }

    return {
      length,
      width,
      height,
    };
  };
