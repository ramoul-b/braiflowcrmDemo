import type React from 'react';

// Provide a global JSX namespace mapping to React's definitions
// to support code that annotates return types as `JSX.Element`.
declare global {
  namespace JSX {
    // Map to React 18/19 JSX types
    // Element
    type Element = React.JSX.Element;
    // Intrinsic elements/attributes as type aliases to avoid empty-interface lint
    type IntrinsicElements = React.JSX.IntrinsicElements;
    type IntrinsicAttributes = React.JSX.IntrinsicAttributes;
  }
}

export {};
