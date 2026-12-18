// Adds DOM matchers such as toBeInTheDocument().
import '@testing-library/jest-dom/vitest'
import { cleanup } from '@testing-library/react'
import { afterEach } from 'vitest'

// Remove rendered components, so tests don't affect each other.
afterEach(cleanup)
